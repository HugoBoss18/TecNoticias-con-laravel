// Panel: búsqueda de noticias con filtros y scroll infinito (reemplaza search_with/end_load de admin.js)
$(function () {
    var $lista = $("#panel_lista");
    if ($lista.length === 0) {
        return;
    }

    var url = $lista.data("url");
    var estado = {
        filtros: { texto: "", desde: "", hasta: "", estado: "1" },
        offset: $lista.children(".result-card").length, // Las 10 que vienen del servidor
        ocupado: false,
        hayMas: true
    };

    function aviso(texto) {
        return $('<li class="panel-aviso"><p style="text-align:center; color:#6b7280; padding:15px;"></p></li>')
            .find("p").text(texto).end();
    }

    function cargar(reiniciar) {
        if (estado.ocupado || (!reiniciar && !estado.hayMas)) {
            return;
        }
        estado.ocupado = true;

        if (reiniciar) {
            estado.offset = 0;
            estado.hayMas = true;
            $lista.empty().append(aviso("Buscando..."));
        } else {
            $lista.append(aviso("Cargando más noticias..."));
        }

        $.getJSON(url, $.extend({}, estado.filtros, { offset: estado.offset }))
            .done(function (r) {
                $lista.find(".panel-aviso").remove();

                if (r.cantidad === 0 && estado.offset === 0) {
                    $lista.append(aviso("No se encontraron coincidencias."));
                } else {
                    $lista.append(r.html);
                }

                estado.offset += r.cantidad;
                estado.hayMas = r.hayMas;

                if (!r.hayMas && estado.offset > 0) {
                    $lista.append(aviso("No hay más coincidencias."));
                }
            })
            .fail(function (xhr) {
                $lista.find(".panel-aviso").remove();
                if (xhr.status === 401 || xhr.status === 419) {
                    window.location.reload(); // Sesión vencida: el servidor manda al login
                    return;
                }
                var texto = (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.message)
                    ? xhr.responseJSON.message
                    : "Ocurrió un error al buscar.";
                $lista.append(aviso(texto));
                estado.hayMas = false;
            })
            .always(function () {
                estado.ocupado = false;
            });
    }

    function filtrar() {
        estado.filtros = {
            texto: String($("#filtro_texto").val() || "").trim(),
            desde: $("#filtro_desde").val(),
            hasta: $("#filtro_hasta").val(),
            estado: $("#filtro_estado").val()
        };
        cargar(true);
    }

    // "Hasta" solo se habilita con "Desde" y no puede ser menor
    $("#filtro_desde").on("change", function () {
        var desde = $(this).val();
        var $hasta = $("#filtro_hasta");
        if (desde) {
            $hasta.prop("disabled", false).attr("min", desde);
            if ($hasta.val() && $hasta.val() < desde) {
                $hasta.val("");
            }
        } else {
            $hasta.prop("disabled", true).val("");
        }
    });

    $("#btn_filtrar").on("click", filtrar);
    $("#filtro_estado").on("change", filtrar); // Igual que el original: cambia al momento

    $("#filtro_texto").on("keypress", function (e) {
        if (e.which === 13) {
            filtrar();
        }
    });

    $("#btn_limpiar_filtros").on("click", function () {
        $("#filtro_texto").val("");
        $("#filtro_desde").val("").trigger("change");
        $("#filtro_estado").val("1");
        filtrar();
    });

    $(window).on("scroll", function () {
        var faltante = $(document).height() - ($(window).height() + $(window).scrollTop());
        if (faltante < 100) {
            cargar(false);
        }
    });
});
