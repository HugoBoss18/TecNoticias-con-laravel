/**
 * Publicador de una sola pantalla (equivalente a inicializarPublicador, mostrarPreview,
 * habilitarFinal, renderizarImagenes, actualizarGaleria y cancelar_edicion de producción).
 *
 * - Las imágenes nuevas se quedan en el navegador y se envían al publicar, en UNA sola petición.
 * - La vista previa pide al servidor el contenido ya filtrado (no guarda nada).
 * - Todo va dentro de esta función para no chocar con las funciones globales de admin.js.
 */
(function ($) {
    "use strict";

    var nodoDatos = document.getElementById("publicador-datos");
    if (!nodoDatos || !document.getElementById("form_publicar")) {
        return;
    }

    var DATOS = JSON.parse(nodoDatos.textContent);
    var URLS = DATOS.urls;
    var LIMITES = DATOS.limites;
    var TIPOS = ["image/jpeg", "image/png", "image/gif", "image/webp"];
    var CLAVE_BORRADOR = "tec_noticias_draft";
    var CLAVE_DEFAULTS = "usar_defaults";
    var VISIBLES = 4;

    var idNoticia = parseInt(DATOS.id, 10) || 0;
    var esNueva = idNoticia === 0;
    var defaults = $.extend({ edicion: "", redaccion: "", fotografia: "", webmaster: "" }, DATOS.defaults);

    var imagenesExistentes = (DATOS.fotos || []).map(function (f) {
        return { id: f.id, url: f.url, miniatura: f.miniatura, pie: f.pie || "" };
    });
    var imagenesNuevas = []; // { file, url (blob), pie }
    var expandido = false;
    var sucio = false;       // Hubo cambios desde que se abrió la pantalla
    var enviando = false;    // Evita el doble envío al publicar
    var saliendo = false;    // Ya se va de la página: no se vuelve a guardar el borrador
    var timerBorrador = null;

    var $form = $("#form_publicar");
    var $vista = $("#vista_previa");
    var $grid = $("#cuadricula_imagenes");
    var $verMas = $("#btn_ver_mas");
    var $inputArchivos = $("#archivos_imagenes");

    // Todas las peticiones llevan el token CSRF y piden JSON
    $.ajaxSetup({
        headers: {
            "X-CSRF-TOKEN": $('meta[name="csrf-token"]').attr("content"),
            "Accept": "application/json"
        }
    });

    /* ==========================================
       Utilidades
       ========================================== */
    function alerta(mensaje) {
        if (typeof window.mostrarAlerta === "function") {
            window.mostrarAlerta(mensaje);
        } else {
            window.alert(mensaje);
        }
    }

    function confirmar(mensaje, alAceptar) {
        if (typeof window.confirmarAccion === "function") {
            window.confirmarAccion(mensaje, alAceptar);
        } else if (window.confirm(mensaje)) {
            alAceptar();
        }
    }

    function editor() {
        var ed = window.tinymce ? tinymce.get("contenido") : null;
        return ed && ed.initialized ? ed : null;
    }

    function contenidoActual() {
        var ed = editor();
        return ed ? ed.getContent() : String($("#contenido").val() || "");
    }

    // Texto visible del HTML (sin etiquetas, espacios ni &nbsp;)
    function textoDe(html) {
        var tmp = document.createElement("div");
        tmp.innerHTML = String(html || "").replace(/<(script|style)[\s\S]*?<\/\1>/gi, "");
        return String(tmp.textContent || "").replace(/[\s ​]+/g, "");
    }

    function formatoBytes(bytes) {
        return (bytes / (1024 * 1024)).toFixed(0) + " MB";
    }

    function mensajeDeError(xhr, porDefecto) {
        var r = xhr.responseJSON;
        if (r && r.errors) {
            var primero = Object.keys(r.errors)[0];
            return r.errors[primero][0];
        }
        return (r && r.message) ? r.message : porDefecto;
    }

    // Manejo común de errores AJAX. Devuelve true si ya se atendió (sesión vencida, etc.)
    function errorDeSesion(xhr) {
        if (xhr.status === 401) {
            saliendo = true;
            window.location.reload();
            return true;
        }
        if (xhr.status === 419) {
            alerta("Tu sesión expiró. La página se recargará para que vuelvas a iniciar sesión.");
            setTimeout(function () { window.location.reload(); }, 2500);
            return true;
        }
        return false;
    }

    /* ==========================================
       Errores junto al campo
       ========================================== */
    var CAMPOS_VALIDADOS = ["titulo", "fecha", "contenido"];

    function marcarError(campo, mensaje) {
        $("#" + campo).addClass("field-invalid");
        $("#" + campo + "-error").text(mensaje);
        if (campo === "contenido" && editor()) {
            $(editor().getContainer()).addClass("field-invalid");
        }
    }

    function limpiarError(campo) {
        $("#" + campo).removeClass("field-invalid");
        $("#" + campo + "-error").text("");
        if (campo === "contenido" && editor()) {
            $(editor().getContainer()).removeClass("field-invalid");
        }
    }

    function enfocarCampo(campo) {
        var nodo = (campo === "contenido" && editor()) ? editor().getContainer() : document.getElementById(campo);
        if (nodo) {
            nodo.scrollIntoView({ behavior: "smooth", block: "center" });
        }
        if (campo !== "contenido") {
            $("#" + campo).trigger("focus");
        }
    }

    function validar() {
        CAMPOS_VALIDADOS.forEach(limpiarError);
        var errores = [];

        if (!String($("#titulo").val() || "").trim()) {
            marcarError("titulo", "Escribe el título de la noticia.");
            errores.push("titulo");
        }
        if (!String($("#fecha").val() || "").trim()) {
            marcarError("fecha", "Selecciona la fecha de la noticia.");
            errores.push("fecha");
        }
        if (!textoDe(contenidoActual())) {
            marcarError("contenido", "Escribe el contenido de la noticia.");
            errores.push("contenido");
        }

        if (errores.length) {
            enfocarCampo(errores[0]);
            return false;
        }
        return true;
    }

    // Errores 422 del servidor: los de título/fecha/contenido van junto al campo
    function mostrarErroresServidor(xhr, porDefecto) {
        var r = xhr.responseJSON || {};
        var errores = r.errors || {};
        var enCampo = CAMPOS_VALIDADOS.filter(function (c) { return errores[c]; });

        if (enCampo.length) {
            volverAEditar(false);
            enCampo.forEach(function (c) { marcarError(c, errores[c][0]); });
            enfocarCampo(enCampo[0]);
            var otros = Object.keys(errores).filter(function (c) { return enCampo.indexOf(c) === -1; });
            if (otros.length) {
                alerta(errores[otros[0]][0]);
            }
            return;
        }
        alerta(mensajeDeError(xhr, porDefecto));
    }

    $("#titulo").on("input", function () { limpiarError("titulo"); });
    $("#fecha").on("change input", function () { limpiarError("fecha"); });

    // Cambios en el formulario (para preguntar al cancelar)
    $form.on("input change", "input, textarea", function () { sucio = true; });

    // TinyMCE se crea (y se vuelve a crear al cambiar el tema) desde admin.js
    if (window.tinymce) {
        tinymce.on("AddEditor", function (e) {
            if (e.editor.id !== "contenido") {
                return;
            }
            e.editor.on("input change undo redo", function (ev) {
                // setContent al restaurar el borrador no cuenta como cambio del usuario
                if (ev && ev.type === "change" && !e.editor.isDirty()) {
                    return;
                }
                sucio = true;
                limpiarError("contenido");
            });
        });
    }

    /* ==========================================
       Borrador automático (solo noticias nuevas)
       ========================================== */
    function leerBorrador() {
        try {
            return JSON.parse(localStorage.getItem(CLAVE_BORRADOR));
        } catch (e) {
            return null;
        }
    }

    function limpiarBorrador() {
        localStorage.removeItem(CLAVE_BORRADOR);
    }

    function detenerBorrador() {
        saliendo = true;
        if (timerBorrador) {
            clearInterval(timerBorrador);
            timerBorrador = null;
        }
    }

    // TinyMCE puede inicializarse después: se reintenta setContent hasta que esté listo
    function restaurarEnEditor(html) {
        var intentos = 0;
        var timer = setInterval(function () {
            intentos++;
            var ed = editor();
            if (ed) {
                if (ed.getContent() !== html) {
                    ed.setContent(html);
                    ed.setDirty(false);
                }
                clearInterval(timer);
            } else if (intentos > 100) { // ~10 segundos
                clearInterval(timer);
            }
        }, 100);
    }

    if (esNueva) {
        var borrador = leerBorrador();
        if (borrador && (borrador.titulo || borrador.introduccion || borrador.contenido)) {
            $("#titulo").val(borrador.titulo || "");
            $("#introduccion").val(borrador.introduccion || "");
            // Se pone en el textarea ANTES de que admin.js cree TinyMCE, y además se reintenta
            $("#contenido").val(borrador.contenido || "");
            restaurarEnEditor(borrador.contenido || "");
        }

        timerBorrador = setInterval(function () {
            if (saliendo || !$vista.prop("hidden")) {
                return;
            }
            localStorage.setItem(CLAVE_BORRADOR, JSON.stringify({
                titulo: $("#titulo").val(),
                introduccion: $("#introduccion").val(),
                contenido: contenidoActual()
            }));
        }, 3000);
    }

    /* ==========================================
       Datos de redacción
       ========================================== */
    function llenarDefaults() {
        $("#edicion").val(defaults.edicion || "");
        $("#redaccion").val(defaults.redaccion || "");
        $("#fotografia").val(defaults.fotografia || "");
        $("#webmaster").val(defaults.webmaster || "");
    }

    if (esNueva && localStorage.getItem(CLAVE_DEFAULTS) === "si") {
        $("#usar_defaults").prop("checked", true);
        llenarDefaults();
    }

    $("#usar_defaults").on("change", function () {
        var marcado = $(this).is(":checked");
        if (marcado) {
            llenarDefaults();
        } else {
            $("#edicion, #redaccion, #fotografia, #webmaster").val("");
        }
        if (esNueva) {
            localStorage.setItem(CLAVE_DEFAULTS, marcado ? "si" : "no");
        }
    });

    $("#btn_guardar_defaults").on("click", function () {
        var $boton = $(this);
        if ($boton.prop("disabled")) {
            return;
        }
        var datos = {
            _method: "PUT",
            edicion: $("#edicion").val(),
            redaccion: $("#redaccion").val(),
            fotografia: $("#fotografia").val(),
            webmaster: $("#webmaster").val()
        };
        $boton.prop("disabled", true);

        $.post(URLS.defaults, datos)
            .done(function () {
                defaults = {
                    edicion: datos.edicion,
                    redaccion: datos.redaccion,
                    fotografia: datos.fotografia,
                    webmaster: datos.webmaster
                };
                alerta("Tus datos predeterminados han sido guardados.");
            })
            .fail(function (xhr) {
                if (!errorDeSesion(xhr)) {
                    alerta(mensajeDeError(xhr, "Error al guardar los predeterminados."));
                }
            })
            .always(function () { $boton.prop("disabled", false); });
    });

    /* ==========================================
       Imágenes
       ========================================== */
    function bytesNuevas() {
        return imagenesNuevas.reduce(function (total, item) { return total + item.file.size; }, 0);
    }

    function agregarArchivos(lista) {
        var rechazadas = [];
        var bytes = bytesNuevas();
        $("#imagenes-error").text("");

        Array.from(lista || []).forEach(function (file) {
            var repetida = imagenesNuevas.some(function (item) {
                var f = item.file;
                return f.name === file.name && f.size === file.size && f.lastModified === file.lastModified;
            });
            if (repetida) {
                return;
            }
            if (TIPOS.indexOf(file.type) === -1) {
                rechazadas.push(file.name + " (formato no permitido)");
                return;
            }
            if (file.size > LIMITES.bytes) {
                rechazadas.push(file.name + " (pesa más de " + formatoBytes(LIMITES.bytes) + ")");
                return;
            }
            if (imagenesNuevas.length >= LIMITES.archivos) {
                rechazadas.push(file.name + " (máximo " + LIMITES.archivos + " imágenes nuevas)");
                return;
            }
            if (LIMITES.bytesTotal && bytes + file.size > LIMITES.bytesTotal) {
                rechazadas.push(file.name + " (entre todas las imágenes nuevas no pueden pasar de " + formatoBytes(LIMITES.bytesTotal) + ")");
                return;
            }
            bytes += file.size;
            imagenesNuevas.push({ file: file, url: URL.createObjectURL(file), pie: "" });
            sucio = true;
        });

        if (rechazadas.length) {
            // .text(): los nombres de archivo nunca se interpretan como HTML
            $("#imagenes-error").text("No se agregaron: " + rechazadas.join(", ") + ".");
        }
        renderizarImagenes();
    }

    // Miniatura → original → placeholder
    function imagenConRespaldo(foto) {
        var $img = $("<img>").attr("alt", foto.pie || "Imagen de la noticia").attr("loading", "lazy");
        var paso = 0;
        $img.on("error", function () {
            paso++;
            if (paso === 1) {
                $img.attr("src", foto.url);
            } else {
                $img.off("error").attr("src", URLS.placeholder);
            }
        });
        return $img.attr("src", foto.miniatura || foto.url);
    }

    function tarjetaExistente(foto) {
        var $card = $('<div class="preview-card foto-card"></div>').attr("data-foto", foto.id);
        var $enlace = $('<a data-fancybox="admin-gallery"></a>').attr("href", foto.url).attr("data-caption", foto.pie);
        $enlace.append(imagenConRespaldo(foto));

        var $pie = $('<input type="text" class="preview-caption pie-existente" maxlength="255" placeholder="Pie de foto (Opcional)">')
            .attr("data-foto", foto.id)
            .attr("aria-label", "Pie de foto")
            .val(foto.pie);

        var $acciones = $('<div class="foto-actions"></div>')
            .append($('<button type="button" class="btn-foto-save">Guardar</button>').attr("data-foto", foto.id))
            .append($('<button type="button" class="btn-foto-delete">Borrar</button>').attr("data-foto", foto.id));

        return $card.append($enlace, $pie, $acciones);
    }

    function tarjetaNueva(item, indice) {
        var $card = $('<div class="preview-card"></div>');
        var $quitar = $('<button type="button" class="remove-preview" aria-label="Quitar imagen">&times;</button>')
            .attr("data-indice", indice);
        var $img = $("<img>").attr("src", item.url).attr("alt", item.file.name).attr("title", item.file.name);
        var $pie = $('<input type="text" class="preview-caption pie-nuevo" maxlength="255" placeholder="Pie de foto (Opcional)">')
            .attr("data-indice", indice)
            .attr("aria-label", "Pie de foto de " + item.file.name)
            .val(item.pie);

        return $card.append($quitar, $img, $pie);
    }

    function renderizarImagenes() {
        $grid.empty();
        imagenesExistentes.forEach(function (foto) { $grid.append(tarjetaExistente(foto)); });
        imagenesNuevas.forEach(function (item, i) { $grid.append(tarjetaNueva(item, i)); });
        actualizarGaleria();
    }

    function actualizarGaleria() {
        var total = imagenesExistentes.length + imagenesNuevas.length;

        if (total <= VISIBLES) {
            expandido = false;
        }

        $grid.prop("hidden", total === 0);
        $grid.toggleClass("expandido", expandido && total > VISIBLES);

        if (total <= VISIBLES) {
            $verMas.prop("hidden", true).text("Ver más");
            return;
        }
        $verMas.prop("hidden", false).text(expandido ? "Ver menos" : "Ver " + (total - VISIBLES) + " más");
    }

    function buscarExistente(id) {
        return imagenesExistentes.find(function (f) { return f.id === id; });
    }

    // Zona para arrastrar o elegir
    var zona = document.getElementById("zona_imagenes");

    zona.addEventListener("click", function (e) {
        if (!e.target.closest("#btn_elegir_imagenes")) {
            $inputArchivos[0].click();
        }
    });
    zona.addEventListener("keydown", function (e) {
        if (e.key === "Enter" || e.key === " ") {
            e.preventDefault();
            $inputArchivos[0].click();
        }
    });
    $("#btn_elegir_imagenes").on("click", function (e) {
        e.stopPropagation();
        $inputArchivos[0].click();
    });
    zona.addEventListener("dragover", function (e) {
        e.preventDefault();
        zona.classList.add("dragover");
    });
    zona.addEventListener("dragleave", function () {
        zona.classList.remove("dragover");
    });
    zona.addEventListener("drop", function (e) {
        e.preventDefault();
        zona.classList.remove("dragover");
        agregarArchivos(e.dataTransfer.files);
    });
    $inputArchivos.on("change", function () {
        agregarArchivos(this.files);
        this.value = ""; // Permite volver a elegir el mismo archivo
    });

    $verMas.on("click", function () {
        expandido = !expandido;
        actualizarGaleria();
    });

    // Los eventos se detienen aquí: admin.js escucha ".remove-preview" en document
    // con su propio arreglo de imágenes y fallaría.
    $grid.on("click", ".remove-preview", function (e) {
        e.stopPropagation();
        var i = parseInt($(this).attr("data-indice"), 10);
        if (!imagenesNuevas[i]) {
            return;
        }
        URL.revokeObjectURL(imagenesNuevas[i].url);
        imagenesNuevas.splice(i, 1);
        $("#imagenes-error").text("");
        renderizarImagenes();
    });

    $grid.on("input", ".pie-nuevo", function (e) {
        e.stopPropagation();
        var i = parseInt($(this).attr("data-indice"), 10);
        if (imagenesNuevas[i]) {
            imagenesNuevas[i].pie = $(this).val();
        }
    });

    $grid.on("input", ".pie-existente", function (e) {
        e.stopPropagation();
        var foto = buscarExistente(parseInt($(this).attr("data-foto"), 10));
        if (foto) {
            foto.pie = $(this).val();
        }
    });

    // Guardar el pie de una foto ya guardada (al momento)
    $grid.on("click", ".btn-foto-save", function (e) {
        e.stopPropagation();
        var $boton = $(this);
        var foto = buscarExistente(parseInt($boton.attr("data-foto"), 10));
        if (!foto || $boton.prop("disabled")) {
            return;
        }
        $boton.prop("disabled", true).text("Guardando...");

        $.post(URLS.foto.replace("__ID__", foto.id), { _method: "PUT", pie: foto.pie })
            .done(function () {
                $boton.text("Guardado ✓");
                $grid.find('.foto-card[data-foto="' + foto.id + '"] a[data-fancybox]').attr("data-caption", foto.pie);
                setTimeout(function () { $boton.text("Guardar"); }, 1500);
            })
            .fail(function (xhr) {
                $boton.text("Guardar");
                if (!errorDeSesion(xhr)) {
                    alerta(mensajeDeError(xhr, "Error al guardar el pie de foto."));
                }
            })
            .always(function () { $boton.prop("disabled", false); });
    });

    // Borrar una foto ya guardada (al momento, con confirmación)
    $grid.on("click", ".btn-foto-delete", function (e) {
        e.stopPropagation();
        var id = parseInt($(this).attr("data-foto"), 10);
        if (!buscarExistente(id)) {
            return;
        }

        confirmar("¿Realmente desea eliminar esta foto?", function () {
            $.post(URLS.foto.replace("__ID__", id), { _method: "DELETE" })
                .done(function () {
                    imagenesExistentes = imagenesExistentes.filter(function (f) { return f.id !== id; });
                    renderizarImagenes();
                })
                .fail(function (xhr) {
                    if (!errorDeSesion(xhr)) {
                        alerta(mensajeDeError(xhr, "Error al eliminar la foto del servidor."));
                    }
                });
        });
    });

    if (typeof Fancybox !== "undefined") {
        Fancybox.bind('[data-fancybox="admin-gallery"]', {});
        Fancybox.bind('[data-fancybox="vista-previa"]', {});
    }

    /* ==========================================
       Vista previa
       ========================================== */
    function figura(src, pie, respaldo) {
        var $fig = $('<figure class="gallery-item"></figure>');
        var $enlace = $('<a data-fancybox="vista-previa"></a>').attr("href", src).attr("data-caption", pie);
        var $img = $("<img>").attr("alt", pie || "Imagen de la noticia");
        if (respaldo) {
            $img.on("error", function () { $img.off("error").attr("src", respaldo); });
        }
        $fig.append($enlace.append($img.attr("src", src)));
        if (pie) {
            $fig.append($('<figcaption style="font-size:.85rem;color:var(--text-muted);margin-top:5px;text-align:center;"></figcaption>').text(pie));
        }
        return $fig;
    }

    function renderizarGaleriaPreview() {
        var $galeria = $("#pv_galeria").empty();
        imagenesExistentes.forEach(function (foto) {
            $galeria.append(figura(foto.url, foto.pie, URLS.placeholder));
        });
        imagenesNuevas.forEach(function (item) {
            $galeria.append(figura(item.url, item.pie, null));
        });

        var hayImagenes = imagenesExistentes.length + imagenesNuevas.length > 0;
        $galeria.prop("hidden", !hayImagenes);
        $("#pv_aviso_carrusel").prop("hidden", hayImagenes);
    }

    function datosTexto() {
        if (window.tinymce && editor()) {
            tinymce.triggerSave();
        }
        return {
            titulo: String($("#titulo").val() || "").trim(),
            introduccion: $("#introduccion").val(),
            contenido: contenidoActual(),
            fecha: $("#fecha").val(),
            destacada: $("#destacada").is(":checked") ? "1" : "0",
            edicion: $("#edicion").val(),
            redaccion: $("#redaccion").val(),
            fotografia: $("#fotografia").val(),
            webmaster: $("#webmaster").val()
        };
    }

    function mostrarPreview() {
        if (!validar()) {
            return;
        }
        var $boton = $("#btn_vista_previa");
        if ($boton.prop("disabled")) {
            return;
        }
        var datos = datosTexto();
        $boton.prop("disabled", true).text("Generando...");

        // El servidor valida y filtra el contenido con LimpiadorHtml (no guarda nada)
        $.post(URLS.previsualizar, {
            titulo: datos.titulo,
            introduccion: datos.introduccion,
            contenido: datos.contenido,
            fecha: datos.fecha
        })
            .done(function (r) {
                $("#pv_titulo").text(r.titulo);
                $("#pv_meta").text("Publicado el " + r.fecha);
                $("#pv_contenido").html(r.contenido); // HTML ya filtrado por el servidor
                $("#pv_edicion").text(String(datos.edicion || "").trim() || "N/A");
                $("#pv_redaccion").text(String(datos.redaccion || "").trim() || "N/A");
                $("#pv_fotografia").text(String(datos.fotografia || "").trim() || "N/A");
                $("#pv_webmaster").text(String(datos.webmaster || "").trim() || "N/A");
                renderizarGaleriaPreview();

                $form.hide();
                $vista.prop("hidden", false);
                window.scrollTo({ top: 0, behavior: "smooth" });
            })
            .fail(function (xhr) {
                if (!errorDeSesion(xhr)) {
                    mostrarErroresServidor(xhr, "No se pudo generar la vista previa.");
                }
            })
            .always(function () { $boton.prop("disabled", false).text("Vista previa"); });
    }

    function volverAEditar(subir) {
        $vista.prop("hidden", true);
        $form.show();
        if (subir !== false) {
            window.scrollTo({ top: 0, behavior: "smooth" });
        }
    }

    $("#btn_vista_previa").on("click", mostrarPreview);
    $("#btn_volver_editar").on("click", function () { volverAEditar(); });

    /* ==========================================
       Finalizar y publicar (una sola petición)
       ========================================== */
    $("#btn_finalizar").on("click", function () {
        if (enviando) {
            return;
        }
        if (!validar()) {
            volverAEditar(false);
            return;
        }

        var $boton = $(this);
        var datos = datosTexto();
        var fd = new FormData();

        if (idNoticia > 0) {
            fd.append("id_noticia", idNoticia);
        }
        Object.keys(datos).forEach(function (campo) {
            fd.append(campo, datos[campo] == null ? "" : datos[campo]);
        });
        fd.append("pies_existentes", JSON.stringify(imagenesExistentes.map(function (f) {
            return { id_foto: f.id, pie: f.pie };
        })));
        imagenesNuevas.forEach(function (item) {
            fd.append("files[]", item.file, item.file.name);
            fd.append("pies[]", item.pie);
        });

        enviando = true;
        $boton.prop("disabled", true).text("Publicando...");
        $("#btn_volver_editar, #btn_cancelar_previa").prop("disabled", true);

        $.ajax({
            url: URLS.guardar,
            type: "POST",
            data: fd,
            processData: false,
            contentType: false
        })
            .done(function (r) {
                detenerBorrador();
                if (esNueva) {
                    limpiarBorrador();
                }
                imagenesNuevas.forEach(function (item) { URL.revokeObjectURL(item.url); });
                // El botón se queda deshabilitado: no se puede volver a enviar
                window.location.href = r.redirect || URLS.panel;
            })
            .fail(function (xhr) {
                enviando = false;
                $boton.prop("disabled", false).text("Finalizar y publicar");
                $("#btn_volver_editar, #btn_cancelar_previa").prop("disabled", false);

                if (errorDeSesion(xhr)) {
                    return;
                }
                if (xhr.status === 413) {
                    alerta("Las imágenes pesan demasiado para enviarlas juntas. Quita algunas e inténtalo de nuevo.");
                    return;
                }
                if (xhr.status === 0) {
                    alerta("No hay conexión con el servidor. Revisa tu conexión e inténtalo de nuevo.");
                    return;
                }
                mostrarErroresServidor(xhr, "Error al publicar la noticia.");
            });
    });

    /* ==========================================
       Cancelar (no borra nada en el servidor)
       ========================================== */
    function hayCambios() {
        if (sucio || imagenesNuevas.length > 0) {
            return true;
        }
        // Noticia nueva con texto (p. ej. un borrador restaurado)
        return esNueva && Boolean(
            String($("#titulo").val() || "").trim() ||
            String($("#introduccion").val() || "").trim() ||
            textoDe(contenidoActual())
        );
    }

    function cancelar() {
        if (enviando) {
            return;
        }
        var salir = function () {
            detenerBorrador();
            if (esNueva) {
                limpiarBorrador();
            }
            imagenesNuevas.forEach(function (item) { URL.revokeObjectURL(item.url); });
            window.location.href = URLS.panel;
        };

        if (!hayCambios()) {
            salir();
            return;
        }
        confirmar(esNueva
            ? "¿Seguro que desea cancelar? Los datos no publicados se perderán."
            : "¿Seguro que desea cancelar los cambios de esta noticia?", salir);
    }

    $("#btn_cancelar, #btn_cancelar_previa").on("click", cancelar);

    /* ==========================================
       Eliminar noticia (solo al editar)
       ========================================== */
    $("#btn_eliminar").on("click", function () {
        if (enviando || !URLS.eliminar) {
            return;
        }
        var $boton = $(this);

        confirmar("¿Está seguro de eliminar esta noticia? Toda la información y fotos asociadas serán eliminadas irreversiblemente.", function () {
            $boton.prop("disabled", true);
            $.post(URLS.eliminar, { _method: "DELETE" })
                .done(function (r) {
                    detenerBorrador();
                    window.location.href = r.redirect || URLS.panel;
                })
                .fail(function (xhr) {
                    $boton.prop("disabled", false);
                    if (!errorDeSesion(xhr)) {
                        alerta(mensajeDeError(xhr, "Error al eliminar la noticia."));
                    }
                });
        });
    });

    renderizarImagenes();
})(jQuery);
