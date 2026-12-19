// Publicador de 4 pasos (reemplaza las funciones to_step*/habilitarFinal/cancelar_edicion de admin.js)
$(function () {
    var $p = $("#publicador");
    if ($p.length === 0) {
        return;
    }

    // Todas las peticiones llevan el token CSRF y piden JSON
    $.ajaxSetup({
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            "Accept": "application/json"
        }
    });

    var id = parseInt($p.data("id"), 10) || 0;
    var modo = $p.data("modo");
    var base = $p.data("url-base");
    var pasoActual = 1;

    // ---------- Utilidades ----------
    function irA(paso) {
        pasoActual = paso;
        $(".paso-contenido").hide();
        $("#paso" + paso).fadeIn("fast");
        $("#pasos .paso").each(function () {
            var n = parseInt($(this).data("paso"), 10);
            $(this)
                .toggleClass("step-dark-left", n <= paso)
                .toggleClass("step-light-left", n > paso)
                .css("cursor", n < paso ? "pointer" : "default");
        });
        window.scrollTo(0, 0);
    }

    // Permite regresar a pasos anteriores, como el original
    $("#pasos .paso").on("click", function () {
        var n = parseInt($(this).data("paso"), 10);
        if (n < pasoActual) {
            irA(n);
        }
    });

    function bloquear($boton) {
        $boton.prop("disabled", true).css("opacity", 0.6);
    }

    function desbloquear($boton) {
        $boton.prop("disabled", false).css("opacity", 1);
    }

    function errorAjax(xhr) {
        if (xhr.status === 401) {
            window.location.reload();
            return;
        }
        if (xhr.status === 419) {
            mostrarAlerta("Tu sesión expiró. Vuelve a iniciar sesión.");
            setTimeout(function () { window.location.reload(); }, 2000);
            return;
        }
        var r = xhr.responseJSON;
        var mensaje = "Ocurrió un error en el servidor.";
        if (r && r.errors) {
            var primero = Object.keys(r.errors)[0];
            mensaje = r.errors[primero][0];
        } else if (r && r.message) {
            mensaje = r.message;
        }
        mostrarAlerta(mensaje);
    }

    function contenidoEditor() {
        var editor = window.tinymce && tinymce.get("contenido");
        return editor ? editor.getContent() : $("#contenido").val();
    }

    function creditos() {
        return {
            edicion: $("#edicion").val(),
            redaccion: $("#redaccion").val(),
            fotografia: $("#fotografia").val(),
            webmaster: $("#webmaster").val()
        };
    }

    // ---------- Paso 1: crear o actualizar ----------
    $("#btn_paso1").on("click", function () {
        var $boton = $(this);
        var datos = {
            titulo: String($("#titulo").val() || "").trim(),
            introduccion: $("#introduccion").val(),
            contenido: contenidoEditor(),
            fecha: $("#fecha").val(),
            destacada: $("#destacada").is(":checked") ? 1 : 0
        };

        if (!datos.titulo || !datos.fecha) {
            mostrarAlerta("Falta capturar la fecha o el título de la noticia.");
            return;
        }

        bloquear($boton);

        var peticion = id > 0
            ? $.post(base + "/" + id, $.extend({ _method: "PUT" }, datos))
            : $.post(base, datos);

        peticion
            .done(function (r) {
                if (!id) {
                    id = r.id;
                    $p.data("id", id);
                    // La URL pasa a la de edición, por si recargan la página
                    history.replaceState(null, "", base + "/" + id + "/editar");
                }
                irA(2);
            })
            .fail(errorAjax)
            .always(function () { desbloquear($boton); });
    });

    // ---------- Paso 2: imágenes (parte 2) ----------
    $("#btn_paso2").on("click", function () {
        irA(3);
    });

    // ---------- Paso 3: créditos y vista previa ----------
    function llenarDefaults() {
        $("#edicion").val($p.data("def-edicion") || "");
        $("#redaccion").val($p.data("def-redaccion") || "");
        $("#fotografia").val($p.data("def-fotografia") || "");
        $("#webmaster").val($p.data("def-webmaster") || "");
    }

    $("#usar_defaults").on("change", function () {
        if ($(this).is(":checked")) {
            llenarDefaults();
            localStorage.setItem("usar_defaults", "si");
        } else {
            $("#edicion, #redaccion, #fotografia, #webmaster").val("");
            localStorage.setItem("usar_defaults", "no");
        }
    });

    // En noticias nuevas, recuerda la última elección (como el original)
    if (modo === "crear" && localStorage.getItem("usar_defaults") === "si") {
        $("#usar_defaults").prop("checked", true);
        llenarDefaults();
    }

    $("#btn_guardar_defaults").on("click", function () {
        var $boton = $(this);
        var datos = creditos();
        bloquear($boton);

        $.post($p.data("url-defaults"), $.extend({ _method: "PUT" }, datos))
            .done(function () {
                $p.data("def-edicion", datos.edicion);
                $p.data("def-redaccion", datos.redaccion);
                $p.data("def-fotografia", datos.fotografia);
                $p.data("def-webmaster", datos.webmaster);
                mostrarAlerta("Tus datos predeterminados han sido guardados.");
            })
            .fail(errorAjax)
            .always(function () { desbloquear($boton); });
    });

    $("#btn_paso3").on("click", function () {
        var $boton = $(this);
        bloquear($boton);

        $.post(base + "/" + id + "/creditos", $.extend({ _method: "PUT" }, creditos()))
            .then(function () {
                return $.getJSON(base + "/" + id + "/vista-previa");
            })
            .done(function (r) {
                $("#vista_previa").html(r.html); // HTML generado y filtrado por el servidor
                irA(4);
            })
            .fail(errorAjax)
            .always(function () { desbloquear($boton); });
    });

    // ---------- Paso 4: publicar ----------
    $("#btn_publicar").on("click", function () {
        var $boton = $(this);
        bloquear($boton);

        $.post(base + "/" + id + "/publicar")
            .done(function (r) {
                window.location.href = r.redirect;
            })
            .fail(function (xhr) {
                errorAjax(xhr);
                desbloquear($boton);
            });
    });

    // ---------- Cancelar / Eliminar ----------
    $(".btn-cancelar").on("click", function () {
        if (!id) {
            confirmarAccion("¿Está seguro de cancelar la publicación? Los datos no guardados se perderán.", function () {
                window.location.href = $p.data("url-panel");
            });
            return;
        }

        var mensaje = modo === "crear"
            ? "¿Está seguro de cancelar la publicación? Se eliminará el borrador que se creó."
            : "¿Está seguro de eliminar esta noticia? Toda la información y fotos asociadas serán eliminadas irreversiblemente.";

        confirmarAccion(mensaje, function () {
            $.post(base + "/" + id, { _method: "DELETE" })
                .done(function (r) {
                    window.location.href = r.redirect;
                })
                .fail(errorAjax);
        });
    });

    irA(1);
});
