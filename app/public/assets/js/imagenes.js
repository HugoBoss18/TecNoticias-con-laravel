// Paso 2 del publicador: selección, subida, pie de foto y borrado de imágenes
$(function () {
    var $p = $("#publicador");
    if ($p.length === 0) {
        return;
    }

    var base = $p.data("url-base");
    var urlFotos = $p.data("url-fotos");
    var TIPOS = ["image/jpeg", "image/png", "image/gif"];
    var MAX_BYTES = 10 * 1024 * 1024;
    var seleccionados = [];

    var $zona = $("#zona_subida");
    var $input = $("#archivos");
    var $previa = $("#preview-container");
    var $album = $("#fotos_album");

    if (typeof Fancybox !== "undefined") {
        Fancybox.bind('[data-fancybox="admin-gallery"]', {});
        Fancybox.bind('[data-fancybox="vista-previa"]', {});
    }

    function primerError(xhr, porDefecto) {
        var r = xhr.responseJSON;
        if (r && r.errors) {
            return r.errors[Object.keys(r.errors)[0]][0];
        }
        return (r && r.message) ? r.message : porDefecto;
    }

    // ---------- Selección y vista previa (antes de subir) ----------
    function agregar(archivos) {
        var rechazados = [];

        Array.from(archivos).forEach(function (f) {
            if (TIPOS.indexOf(f.type) === -1 || f.size > MAX_BYTES) {
                rechazados.push(f.name);
                return;
            }
            var repetido = seleccionados.some(function (s) {
                return s.name === f.name && s.size === f.size && s.lastModified === f.lastModified;
            });
            if (!repetido) {
                seleccionados.push(f);
            }
        });

        if (rechazados.length) {
            mostrarAlerta("Se omitieron archivos no válidos (solo JPG, PNG o GIF de hasta 10 MB): " + rechazados.join(", "));
        }
        dibujarPrevia();
    }

    function dibujarPrevia() {
        $previa.empty();
        seleccionados.forEach(function (f, i) {
            var url = URL.createObjectURL(f);
            var $tarjeta = $('<div class="preview-card"></div>');
            $tarjeta.append($('<button type="button" class="remove-preview">✕</button>').attr("data-index", i));
            $tarjeta.append($("<img>").attr("src", url).on("load", function () { URL.revokeObjectURL(url); }));
            // .text(): el nombre del archivo nunca se interpreta como HTML
            $tarjeta.append($('<div class="preview-name"></div>').text(f.name));
            $previa.append($tarjeta);
        });
    }

    $zona.on("click", function (e) {
        if ($(e.target).is("#archivos, #btn_elegir")) {
            return;
        }
        $input[0].click();
    });

    $("#btn_elegir").on("click", function (e) {
        e.stopPropagation();
        $input[0].click();
    });

    $zona.on("dragover", function (e) {
        e.preventDefault();
        $zona.addClass("dragover");
    });

    $zona.on("dragleave", function () {
        $zona.removeClass("dragover");
    });

    $zona.on("drop", function (e) {
        e.preventDefault();
        $zona.removeClass("dragover");
        agregar(e.originalEvent.dataTransfer.files);
    });

    $input.on("change", function () {
        agregar(this.files);
        this.value = ""; // Permite volver a elegir el mismo archivo
    });

    $previa.on("click", ".remove-preview", function (e) {
        e.stopPropagation();
        seleccionados.splice(parseInt($(this).data("index"), 10), 1);
        dibujarPrevia();
    });

    // ---------- Subida ----------
    $("#btn_subir").on("click", function () {
        var id = parseInt($p.data("id"), 10) || 0;

        if (!id) {
            mostrarAlerta("Primero debes guardar el contenido de la noticia.");
            return;
        }
        if (!seleccionados.length) {
            mostrarAlerta("Por favor, selecciona al menos una imagen.");
            return;
        }

        var datos = new FormData();
        seleccionados.forEach(function (f) {
            datos.append("files[]", f);
        });

        var $boton = $(this).prop("disabled", true);
        $("#estatus_subida").text("Subiendo imágenes, por favor espere...");
        $("#cargando").show();

        $.ajax({
            url: base + "/" + id + "/fotos",
            type: "POST",
            data: datos,
            processData: false,
            contentType: false
        })
        .done(function (r) {
            $album.append(r.html);
            seleccionados = [];
            dibujarPrevia();
            $("#estatus_subida").text("✓ " + r.cantidad + " imagen(es) subida(s) correctamente");
            setTimeout(function () { $("#estatus_subida").text(""); }, 3000);
        })
        .fail(function (xhr) {
            $("#estatus_subida").text("");
            var r = xhr.responseJSON;

            // Si algunas sí se guardaron, se muestran y se limpia la selección
            if (r && r.html) {
                $album.append(r.html);
                seleccionados = [];
                dibujarPrevia();
            }

            if (xhr.status === 413) {
                mostrarAlerta("Las imágenes pesan demasiado para enviarlas juntas. Súbelas en grupos más pequeños.");
            } else if (xhr.status === 419) {
                mostrarAlerta("Tu sesión expiró. Vuelve a iniciar sesión.");
            } else {
                mostrarAlerta(primerError(xhr, "Error al subir las imágenes."));
            }
        })
        .always(function () {
            $boton.prop("disabled", false);
            $("#cargando").hide();
        });
    });

    // ---------- Pie de foto ----------
    $album.on("click", ".btn-foto-save", function () {
        var $tarjeta = $(this).closest(".foto-card");
        var $estatus = $tarjeta.find(".foto-estatus").text("Guardando...").css("color", "var(--text-muted)");

        $.post(urlFotos + "/" + $tarjeta.data("id"), {
            _method: "PUT",
            pie: $tarjeta.find(".foto-pie").val()
        })
        .done(function () {
            $estatus.text("Guardado").css("color", "green");
            $tarjeta.find("a[data-fancybox]").attr("data-caption", $tarjeta.find(".foto-pie").val());
        })
        .fail(function (xhr) {
            $estatus.text("Error").css("color", "red");
            mostrarAlerta(primerError(xhr, "Error al guardar el pie de foto."));
        });
    });

    // ---------- Borrar ----------
    $album.on("click", ".btn-foto-delete", function () {
        var $tarjeta = $(this).closest(".foto-card");

        confirmarAccion("¿Realmente desea eliminar esta foto?", function () {
            $.post(urlFotos + "/" + $tarjeta.data("id"), { _method: "DELETE" })
                .done(function () {
                    $tarjeta.fadeOut("slow", function () { $(this).remove(); });
                })
                .fail(function (xhr) {
                    mostrarAlerta(primerError(xhr, "Error al eliminar la foto del servidor."));
                });
        });
    });
});
