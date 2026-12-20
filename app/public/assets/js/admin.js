/**
 * TEC NOTICIAS CMS - JavaScript Principal (admin.js)
 * Optimizado para jQuery 4.0.0 y TinyMCE 7
 */

/* ==========================================
   1. VARIABLES DE ESTADO GLOBALES
   ========================================== */
// Búsqueda (index.php)
var start = 10;
var limit = 10;
var busy = 0;
var text = "";
// ACTUALIZACIÓN: Reemplazamos la variable única por inicio y fin
var fecha_inicio = "";
var fecha_fin = "";
var estatus = 1; // Filtro por defecto (Publicadas)

// Publicador (publicar.php)
var vp_titulo = "";
var vp_fecha = "";
var vp_introduccion = "";
var vp_contenido = "";
var vp_edicion = "";
var vp_redaccion = "";
var vp_fotografia = "";
var vp_webmaster = "";
var destacada = 0;
var imagenesNuevas = [];
var imagenesExistentes = [];
var expandido = false;

/* ==========================================
   2. INICIALIZACIÓN DEL DOCUMENTO
   ========================================== */

// 2.1 Función Global para Iniciar/Reiniciar TinyMCE
window.initTinyMCE = function() {
    if (typeof tinymce !== "undefined" && $("#contenido").length > 0) {
        var isDark = localStorage.getItem("tema") === "oscuro";
        
        // Si ya existe el editor, lo destruimos para recrearlo con el nuevo tema
        if (tinymce.get("contenido")) {
            tinymce.remove("#contenido");
        }

        tinymce.init({
            selector: '#contenido',
            license_key: 'gpl',
            height: 400,
            menubar: false,
            toolbar_mode: window.innerWidth < 640 ? 'sliding' : 'wrap',
            mobile: {
                toolbar_mode: 'sliding',
                height: 320
            },
            
            skin: isDark ? 'oxide-dark' : 'oxide',
            content_css: isDark ? 'dark' : 'default',
            
            plugins: [
                'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
                'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
                'insertdatetime', 'media', 'table', 'wordcount'
            ],
            toolbar: 'undo redo | blocks | ' +
            'bold italic underline forecolor | alignleft aligncenter ' +
            'alignright alignjustify | bullist numlist outdent indent | ' +
            'table link image media | removeformat | fullscreen preview',
            
            content_style: isDark 
                ? 'body { font-family: "Inter", sans-serif; font-size:16px; color: #f8fafc; background-color: #1e293b; }' 
                : 'body { font-family: "Inter", sans-serif; font-size:16px; color: #374151; }'
        });
    }
};

$(function() {
    
    // Llamamos a la función al cargar la página
    initTinyMCE();

    // 2.2 Scroll Infinito (index.php) - Adaptado a la ventana
    if ($("#infinite_scroll").length > 0) {
        $(window).on("scroll", function () { 
            var scrollHeight = $(document).height();
            var scrollPosition = $(window).height() + $(window).scrollTop();
            
            if((scrollHeight - scrollPosition) < 100 && busy === 0) {
                $("#infinite_scroll").append('<li class="loading" style="text-align:center; padding:15px; color:#718096;">Cargando mas noticias...</li>');
                busy = 1;
                end_load();
            }
        });
    }

   // 2.3 Checkbox de Datos Predeterminados (publicar.php)
    $("#default_checkbox").on("change", function(){
        if(!$(this).is(":checked")) {
            $("#edicion, #redaccion, #fotografia, #webmaster").val("");
            localStorage.setItem("usar_defaults", "no"); 
        } else {
            $("#edicion").val(typeof def_edicion !== 'undefined' ? def_edicion : "");
            $("#redaccion").val(typeof def_redaccion !== 'undefined' ? def_redaccion : "");
            $("#fotografia").val(typeof def_fotografia !== 'undefined' ? def_fotografia : "");
            $("#webmaster").val(typeof def_webmaster !== 'undefined' ? def_webmaster : "");
            localStorage.setItem("usar_defaults", "si"); 
        }
    });

    // Inicializacion de la pantalla unica de publicacion
    if ($("#formEnviar").length > 0) {
        inicializarPublicador();
    }

    // ==========================================
    // MOTOR GLOBAL DE ALERTAS (Un solo boton)
    // ==========================================
    window.mostrarAlerta = function(mensaje) {
        // 1. Usamos la inyeccion de la ventana que ya creamos
        window.confirmarAccion(mensaje, null);
        
        // 2. Modificamos la apariencia para que parezca una alerta
        $("#custom-dialog-overlay h3").text("Aviso");
        $("#btn-dialog-cancelar").hide();
        $("#btn-dialog-aceptar").text("Entendido");
        
        // 3. Cuando el usuario cierre la alerta, restauramos la ventana a la normalidad
        $("#btn-dialog-aceptar").on("click", function() {
            $("#custom-dialog-overlay h3").text("Confirmacion");
            $("#btn-dialog-cancelar").show();
            $("#btn-dialog-aceptar").text("Aceptar");
        });
    };

    // ==========================================
    // MOTOR GLOBAL DE DIALOGOS (INYECCION DINAMICA)
    // ==========================================
    window.confirmarAccion = function(mensaje, callbackAceptar) {
        // 1. Si el HTML no existe en el documento, lo creamos e inyectamos al vuelo
        if ($("#custom-dialog-overlay").length === 0) {
            var modalHTML = 
                '<div id="custom-dialog-overlay" style="display: none;">' +
                    '<div class="custom-dialog-box">' +
                        '<h3 style="margin-top: 0; margin-bottom: 15px; font-family: \'Playfair Display\', serif;">Confirmacion</h3>' +
                        '<p id="custom-dialog-mensaje" style="margin-bottom: 25px; line-height: 1.5;"></p>' +
                        '<div style="display: flex; justify-content: center; gap: 15px;">' +
                            '<button id="btn-dialog-cancelar" class="btn-light" style="padding: 8px 20px;">Cancelar</button>' +
                            '<button id="btn-dialog-aceptar" class="btn-primary" style="background-color: #ef4444; padding: 8px 20px; border: none; color: white;">Aceptar</button>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            $("body").append(modalHTML);
        }

        // 2. Insertamos el texto solicitado y mostramos la ventana (usando flex para centrar)
        $("#custom-dialog-mensaje").text(mensaje);
        $("#custom-dialog-overlay").css("display", "flex");

        // 3. Capturar el boton Aceptar (limpiando eventos anteriores con off)
        $("#btn-dialog-aceptar").off("click").on("click", function() {
            $("#custom-dialog-overlay").hide();
            if (typeof callbackAceptar === "function") {
                callbackAceptar();
            }
        });

        // 4. Capturar el boton Cancelar
        $("#btn-dialog-cancelar").off("click").on("click", function() {
            $("#custom-dialog-overlay").hide();
        });
    };

    // ----------------------------------------------------
    // Conectar el boton de Cerrar Sesion al nuevo motor
    // ----------------------------------------------------
    if ($("#btn-logout").length > 0) {
        $("#btn-logout").on("click", function(e) {
            e.preventDefault();
            var urlDestino = $(this).attr("href");
            // Laravel: si el enlace trae data-form, se envía ese formulario POST (con CSRF)
            var idFormulario = $(this).attr("data-form");

            confirmarAccion("¿Esta seguro de que desea cerrar la sesion?", function() {
                var formulario = idFormulario ? document.getElementById(idFormulario) : null;
                if (formulario) {
                    formulario.submit();
                } else {
                    window.location.href = urlDestino;
                }
            });
        });
    }

}); 

/* ==========================================
   3. MÓDULO BÚSQUEDA (INDEX)
   ========================================== */
function search_with() {
    $("#infinite_scroll").html("");
    text = $("#the_text").val();
    // ACTUALIZACIÓN: Capturamos ambas fechas de los inputs
    fecha_inicio = $("#fecha_inicio").val();
    fecha_fin = $("#fecha_fin").val();
    estatus = $("#the_status").val(); 
    start_search();
}

function reset_search() {
    $("#the_text").val("");
    // ACTUALIZACIÓN: Reseteamos ambas fechas
    $("#fecha_inicio").val("");
    $("#fecha_fin").val("");
    // Disparar el evento change para que se vuelva a bloquear el campo "Hasta"
    $("#fecha_inicio").trigger("change");
    $("#the_status").val("1");
    search_with();
}

function manejarErrorSesionAjax(xhr) {
    if (xhr && xhr.status === 401) {
        window.location.href = "login.php";
        return true;
    }
    return false;
}

function start_search() {
    $("#infinite_scroll").append('<li class="loading" style="text-align:center; padding:15px; color:#718096;">Buscando...</li>');
    busy = 1;
    
    // ACTUALIZACIÓN: Enviamos las dos variables de fecha en lugar de una sola
    $.post("ajax/search.php", {
        text: text, 
        start: 0, 
        limit: limit, 
        fecha_inicio: fecha_inicio, 
        fecha_fin: fecha_fin, 
        estatus: estatus, 
        vista: 'admin'
    }, function(datos) {
        $(".loading").fadeOut('fast', function() { $(this).remove(); });
        datos = String(datos).trim();
        
        if(datos === "0" || datos === "") {
            $("#infinite_scroll").append('<li><p style="text-align:center; color:#6b7280; padding:15px;">No se encontraron coincidencias.</p></li>');
        } else {
            $("#infinite_scroll").append(datos);
            start = 10;
        }
        busy = 0;
    }).fail(function(xhr) {
        $(".loading").remove();
        busy = 0;
        manejarErrorSesionAjax(xhr);
    });
}

function end_load() {
    // ACTUALIZACIÓN: Enviamos las dos variables de fecha en la carga de scroll infinito
    $.post("ajax/search.php", {
        text: text, 
        start: start, 
        limit: limit, 
        fecha_inicio: fecha_inicio, 
        fecha_fin: fecha_fin, 
        estatus: estatus, 
        vista: 'admin'
    }, function(datos) {
        $(".loading").fadeOut('fast', function() { $(this).remove(); });
        datos = String(datos).trim();
        
        if(datos === "0" || datos === "") {
            $("#infinite_scroll").append('<li><p style="text-align:center; color:#6b7280; padding:15px;">No se encontraron mas coincidencias.</p></li>');            
            busy = 1; 
        } else {
            $("#infinite_scroll").append(datos);
            start = parseInt(start) + 10;
            busy = 0;
        }
    }).fail(function(xhr) {
        $(".loading").remove();
        busy = 0;
        manejarErrorSesionAjax(xhr);
    });
}

function submitForEdit(idN) {
    $("form#edit_form_" + idN).submit();	
}

/* ==========================================
   4. MÓDULO PUBLICADOR DE UNA PANTALLA
   ========================================== */
var draftKey = "tec_noticias_draft";

function inicializarPublicador() {
    imagenesExistentes = Array.isArray(imagenesExistentesIniciales)
        ? imagenesExistentesIniciales.slice()
        : [];
    imagenesNuevas = [];

    if (id_noticia === 0) {
        var draft = null;
        try { draft = JSON.parse(localStorage.getItem(draftKey)); } catch (e) {}
        if (draft) {
            $("#titulo").val(draft.titulo || "");
            $("#introduccion").val(draft.introduccion || "");
            $("#contenido").val(draft.contenido || "");
            setTimeout(function() {
                if (typeof tinymce !== "undefined" && tinymce.get("contenido")) {
                    tinymce.get("contenido").setContent(draft.contenido || "");
                }
            }, 300);
        }
    }

    if (id_noticia === 0 && localStorage.getItem("usar_defaults") === "si") {
        $("#default_checkbox").prop("checked", true);
        $("#edicion").val(def_edicion);
        $("#redaccion").val(def_redaccion);
        $("#fotografia").val(def_fotografia);
        $("#webmaster").val(def_webmaster);
    }

    renderizarImagenes();
    iniciarEventosImagenes();
    iniciarBorrador();
}

function iniciarBorrador() {
    setInterval(function() {
        if (id_noticia !== 0 || $("#preview-view").is(":visible")) return;
        var contenido = $("#contenido").val();
        if (typeof tinymce !== "undefined" && tinymce.get("contenido")) {
            contenido = tinymce.get("contenido").getContent();
        }
        localStorage.setItem(draftKey, JSON.stringify({
            titulo: $("#titulo").val(),
            introduccion: $("#introduccion").val(),
            contenido: contenido
        }));
    }, 3000);
}

function limpiarBorrador() {
    localStorage.removeItem(draftKey);
}

function validarPreview() {
    if (typeof tinymce !== "undefined" && tinymce.get("contenido")) {
        tinymce.triggerSave();
    }
    var titulo = String($("#titulo").val() || "").trim();
    var contenidoHtml = $("#contenido").val();
    var contenidoTexto = $("<div>").html(contenidoHtml).text();
    var contenido = String(contenidoTexto || "").trim();
    var valido = true;

    $("#titulo, #contenido").removeClass("field-invalid");
    $("#titulo-error, #contenido-error").text("");

    if (!titulo) {
        $("#titulo").addClass("field-invalid");
        $("#titulo-error").text("Escribe el titulo de la noticia.");
        $("#titulo").trigger("focus");
        $("#titulo")[0].scrollIntoView({ behavior: "smooth", block: "center" });
        valido = false;
    }
    if (!contenido) {
        $("#contenido").addClass("field-invalid");
        $("#contenido-error").text("Escribe el contenido de la noticia.");
        if (valido) {
            if (typeof tinymce !== "undefined" && tinymce.get("contenido")) {
                tinymce.get("contenido").getContainer().scrollIntoView({ behavior: "smooth", block: "center" });
            } else if ($("#contenido")[0]) {
                $("#contenido")[0].scrollIntoView({ behavior: "smooth", block: "center" });
            }
        }
        valido = false;
    }
    return valido;
}

function mostrarPreview() {
    if (!validarPreview()) return;

    var fecha = $("#fecha").val();
    var fechaTexto = fecha;
    if (/^\d{4}-\d{2}-\d{2}$/.test(fecha)) {
        var partes = fecha.split("-");
        fechaTexto = partes[2] + "/" + partes[1] + "/" + partes[0];
    }

    $("#pv_titulo").text($("#titulo").val());
    $("#pv_meta").text("Publicado el " + fechaTexto);
    $("#pv_contenido").html($("#contenido").val());
    $("#pv_edicion").text($("#edicion").val() || "N/A");
    $("#pv_redaccion").text($("#redaccion").val() || "N/A");
    $("#pv_fotografia").text($("#fotografia").val() || "N/A");
    $("#pv_webmaster").text($("#webmaster").val() || "N/A");
    renderizarGaleriaPreview();

    $("#formEnviar").hide();
    $("#preview-view").prop("hidden", false);
    window.scrollTo({ top: 0, behavior: "smooth" });
}

window.mostrarPreview = mostrarPreview;

function volverAEditar() {
    $("#preview-view").prop("hidden", true);
    $("#formEnviar").show();
    window.scrollTo({ top: 0, behavior: "smooth" });
}

function habilitarFinal() {
    if (!validarPreview()) {
        volverAEditar();
        return;
    }
    var boton = $("#btn-final-publish");
    if (boton.prop("disabled")) return;
    boton.prop("disabled", true).text("Publicando...");

    var formData = new FormData();
    formData.append("id_noticia", id_noticia);
    formData.append("titulo", $("#titulo").val());
    formData.append("introduccion", $("#introduccion").val());
    formData.append("contenido", $("#contenido").val());
    formData.append("fecha", $("#fecha").val());
    formData.append("destacada", $("#destacada_check").is(":checked") ? "1" : "0");
    formData.append("edicion", $("#edicion").val());
    formData.append("redaccion", $("#redaccion").val());
    formData.append("fotografia", $("#fotografia").val());
    formData.append("webmaster", $("#webmaster").val());
    formData.append("pies_existentes", JSON.stringify(imagenesExistentes.map(function(foto) {
        return { id_foto: foto.id, pie: foto.pie };
    })));

    imagenesNuevas.forEach(function(item) {
        formData.append("files[]", item.file);
        formData.append("pies[]", item.pie);
    });

    $.ajax({
        url: "ajax/publish.php",
        type: "POST",
        data: formData,
        processData: false,
        contentType: false,
        success: function(datos) {
            if (String(datos).trim().startsWith("1")) {
                limpiarBorrador();
                imagenesNuevas.forEach(function(item) { URL.revokeObjectURL(item.previewUrl); });
                window.location.href = "index.php";
            } else {
                mostrarAlerta(datos);
                boton.prop("disabled", false).text("Finalizar y publicar");
            }
        },
        error: function(xhr) {
            if (manejarErrorSesionAjax(xhr)) return;
            mostrarAlerta("Error al publicar la noticia.");
            boton.prop("disabled", false).text("Finalizar y publicar");
        }
    });
}

function cancelar_edicion() {
    var hayContenido = String($("#titulo").val() || "").trim() ||
        String($("#introduccion").val() || "").trim();
    try {
        if (typeof tinymce !== "undefined" && tinymce.get("contenido")) {
            hayContenido = hayContenido ||
                String(tinymce.get("contenido").getContent({ format: "text" }) || "").trim();
        }
    } catch (e) {}
    var esNueva = id_noticia === 0;
    var ejecutarCancelacion = function() {
        limpiarBorrador();
        imagenesNuevas.forEach(function(item) { URL.revokeObjectURL(item.previewUrl); });
        window.location.href = "index.php";
    };

    if (hayContenido || imagenesNuevas.length > 0) {
        confirmarAccion(esNueva
            ? "¿Seguro que desea cancelar? Los datos no publicados se perderan."
            : "¿Seguro que desea cancelar los cambios de esta noticia?", ejecutarCancelacion);
    } else {
        ejecutarCancelacion();
    }
}

// Exponer acciones usadas por los botones de publicar.php.
window.cancelar_edicion = cancelar_edicion;

function save_defaults() {
    var edicion = $("#edicion").val();
    var redaccion = $("#redaccion").val();
    var fotografia = $("#fotografia").val();
    var webmaster = $("#webmaster").val();

    $.post("ajax/process.php", {
        edicion: edicion, redaccion: redaccion,
        fotografia: fotografia, webmaster: webmaster, funcion: "save_defaults"
    }, function(datos) {
        if (String(datos).trim() === "1") {
            def_edicion = edicion;
            def_redaccion = redaccion;
            def_fotografia = fotografia;
            def_webmaster = webmaster;
            mostrarAlerta("Tus datos predeterminados han sido guardados.");
        } else {
            mostrarAlerta("Error al guardar los predeterminados.");
        }
    }).fail(function(xhr) {
        if (!manejarErrorSesionAjax(xhr)) {
            mostrarAlerta("Error al guardar los predeterminados.");
        }
    });
}

/* ==========================================
   5. MÓDULO IMÁGENES
   ========================================== */
function iniciarEventosImagenes() {
    var dropZone = document.getElementById("drop-zone");
    var fileInput = document.getElementById("files");

    dropZone.addEventListener("click", function(e) {
        if (!e.target.closest(".upload-select-btn")) fileInput.click();
    });
    dropZone.addEventListener("keydown", function(e) {
        if (e.key === "Enter" || e.key === " ") {
            e.preventDefault();
            fileInput.click();
        }
    });
    document.querySelector(".upload-select-btn").addEventListener("click", function(e) {
        e.stopPropagation();
        fileInput.click();
    });
    dropZone.addEventListener("dragover", function(e) {
        e.preventDefault();
        dropZone.classList.add("dragover");
    });
    dropZone.addEventListener("dragleave", function() { dropZone.classList.remove("dragover"); });
    dropZone.addEventListener("drop", function(e) {
        e.preventDefault();
        dropZone.classList.remove("dragover");
        agregarArchivos(e.dataTransfer.files);
    });
    fileInput.addEventListener("change", function() {
        agregarArchivos(this.files);
        this.value = "";
    });

    $("#toggle-imagenes").on("click", function() {
        expandido = !expandido;
        actualizarGaleria();
    });

    $("#btn-back-edit").on("click", volverAEditar);
    $("#btn-final-publish").on("click", habilitarFinal);
}

function agregarArchivos(fileList) {
    Array.from(fileList).forEach(function(file) {
        if (!file.type.startsWith("image/")) return;
        var existe = imagenesNuevas.some(function(item) {
            var f = item.file;
            return f.name === file.name && f.size === file.size && f.lastModified === file.lastModified;
        });
        if (!existe) {
            imagenesNuevas.push({ file: file, previewUrl: URL.createObjectURL(file), pie: "" });
        }
    });
    renderizarImagenes();
}

function renderizarImagenes() {
    var contenedor = $("#preview-container");
    contenedor.empty();

    imagenesExistentes.forEach(function(foto) {
        var card = $('<div class="preview-card foto-card"></div>');
        card.attr("id", "foto_div_" + foto.id);
        card.append('<a href="' + escaparAtributo(foto.src) + '" data-fancybox="admin-gallery"><img src="' + escaparAtributo(foto.src) + '" alt="Imagen existente"></a>');
        card.append('<input type="text" class="preview-caption caption-existente" data-id="' + foto.id + '" value="' + escaparAtributo(foto.pie) + '" placeholder="Pie de foto (Opcional)">');
        card.append('<div class="foto-actions"><button type="button" class="btn-foto-save" data-save-id="' + foto.id + '">Guardar</button><button type="button" class="btn-foto-delete" data-delete-id="' + foto.id + '" data-ext="' + escaparAtributo(foto.ext) + '">Borrar</button></div>');
        contenedor.append(card);
    });

    imagenesNuevas.forEach(function(item, index) {
        var card = $('<div class="preview-card"></div>');
        card.append('<button type="button" class="remove-preview" data-index="' + index + '" aria-label="Quitar imagen">&times;</button>');
        card.append('<img src="' + escaparAtributo(item.previewUrl) + '" alt="' + escaparAtributo(item.file.name) + '">');
        card.append('<input type="text" class="preview-caption caption-nueva" data-index="' + index + '" value="' + escaparAtributo(item.pie) + '" placeholder="Pie de foto (Opcional)">');
        contenedor.append(card);
    });

    actualizarGaleria();
    if (typeof Fancybox !== "undefined") {
        Fancybox.bind("[data-fancybox]", {});
    }
}

function actualizarGaleria() {
    var total = imagenesExistentes.length + imagenesNuevas.length;
    var grid = $("#preview-container");
    var boton = $("#toggle-imagenes");

    if (total <= 4) {
        expandido = false;
    }

    grid.prop("hidden", total === 0);
    grid.toggleClass("expandido", expandido && total > 4);

    if (total === 0 || total <= 4) {
        boton.prop("hidden", true).text("Ver más");
        return;
    }

    boton.prop("hidden", false);
    if (expandido) {
        boton.text("Ver menos");
    } else {
        boton.text("Ver " + (total - 4) + " más");
    }
}

function escaparAtributo(valor) {
    return String(valor == null ? "" : valor)
        .replace(/&/g, "&amp;").replace(/"/g, "&quot;")
        .replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

function renderizarGaleriaPreview() {
    var html = "";
    imagenesExistentes.forEach(function(foto) {
        html += '<figure class="gallery-item"><img src="' + escaparAtributo(foto.src) + '" alt="' + escaparAtributo(foto.pie) + '">';
        if (foto.pie) html += '<figcaption style="font-size:.85rem;color:var(--text-muted);margin-top:5px;text-align:center;">' + escaparAtributo(foto.pie) + '</figcaption>';
        html += '</figure>';
    });
    imagenesNuevas.forEach(function(item) {
        html += '<figure class="gallery-item"><img src="' + escaparAtributo(item.previewUrl) + '" alt="' + escaparAtributo(item.pie) + '">';
        if (item.pie) html += '<figcaption style="font-size:.85rem;color:var(--text-muted);margin-top:5px;text-align:center;">' + escaparAtributo(item.pie) + '</figcaption>';
        html += '</figure>';
    });
    $("#pv_galeria").html(html);
}

$(document).on("input", ".caption-nueva", function() {
    var index = parseInt($(this).attr("data-index"), 10);
    imagenesNuevas[index].pie = $(this).val();
});

$(document).on("input", ".caption-existente", function() {
    var idFoto = parseInt($(this).attr("data-id"), 10);
    var foto = imagenesExistentes.find(function(item) { return item.id === idFoto; });
    if (foto) foto.pie = $(this).val();
});

$(document).on("click", ".remove-preview", function() {
    var index = parseInt($(this).attr("data-index"), 10);
    URL.revokeObjectURL(imagenesNuevas[index].previewUrl);
    imagenesNuevas.splice(index, 1);
    renderizarImagenes();
});

$(document).on("click", "[data-save-id]", function() {
    var idFoto = parseInt($(this).attr("data-save-id"), 10);
    var foto = imagenesExistentes.find(function(item) { return item.id === idFoto; });
    if (!foto) return;
    $.post("ajax/process_images.php", { id_foto: idFoto, pie: foto.pie, funcion: "foto_update" }, function(datos) {
        if (String(datos).trim() !== "1") mostrarAlerta("Error al guardar el pie de foto.");
    }).fail(function(xhr) {
        if (!manejarErrorSesionAjax(xhr)) {
            mostrarAlerta("Error al guardar el pie de foto.");
        }
    });
});

$(document).on("click", "[data-delete-id]", function() {
    var idFoto = parseInt($(this).attr("data-delete-id"), 10);
    var ext = $(this).attr("data-ext");
    confirmarAccion("¿Realmente desea eliminar esta foto?", function() {
        $.post("ajax/process_images.php", { id_foto: idFoto, ext: ext, funcion: "foto_delete" }, function(datos) {
            if (String(datos).trim() !== "error" && String(datos).trim() !== "") {
                imagenesExistentes = imagenesExistentes.filter(function(foto) { return foto.id !== idFoto; });
                $("#foto_div_" + idFoto).remove();
                actualizarGaleria();
            } else {
                mostrarAlerta("Error al eliminar la foto del servidor.");
            }
        }).fail(function(xhr) {
            if (!manejarErrorSesionAjax(xhr)) {
                mostrarAlerta("Error al eliminar la foto del servidor.");
            }
        });
    });
});
/* ==========================================
   7. MODO OSCURO (SELECTOR DE TEMA)
   ========================================== */
document.addEventListener("DOMContentLoaded", function() {

    const selectorTema = document.getElementById("theme-selector");

    function aplicarTema(tema) {

        let esOscuro = false;

        if (tema === "oscuro") {
            esOscuro = true;
        } else if (tema === "claro") {
            esOscuro = false;
        } else {
            tema = "auto";
            esOscuro = window.matchMedia("(prefers-color-scheme: dark)").matches;
        }

        if (esOscuro) {
            document.body.classList.add("dark-mode");
        } else {
            document.body.classList.remove("dark-mode");
        }

        localStorage.setItem("tema", tema);

        if (selectorTema) {
            selectorTema.value = tema;
        }

        if (typeof window.initTinyMCE === "function") {
            window.initTinyMCE();
        }
    }

    // Tema inicial
    const temaGuardado = localStorage.getItem("tema") || "auto";
    aplicarTema(temaGuardado);

    // Cambio desde el combobox
    if (selectorTema) {
        selectorTema.addEventListener("change", function() {
            aplicarTema(this.value);
        });
    }

    // Cambio del sistema operativo
    window.matchMedia("(prefers-color-scheme: dark)")
        .addEventListener("change", function() {
            if ((localStorage.getItem("tema") || "auto") === "auto") {
                aplicarTema("auto");
            }
        });
});