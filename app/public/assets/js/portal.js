// Portal público: tema, galería, búsqueda y scroll infinito

// ---------- Tema y galería ----------
document.addEventListener("DOMContentLoaded", function () {
    if (typeof Fancybox !== "undefined") {
        Fancybox.bind("[data-fancybox]", {});
    }

    function aplicarTema(tema) {
        var esOscuro;
        if (tema === "oscuro") {
            esOscuro = true;
        } else if (tema === "claro") {
            esOscuro = false;
        } else {
            tema = "auto";
            esOscuro = window.matchMedia("(prefers-color-scheme: dark)").matches;
        }
        document.body.classList.toggle("dark-mode", esOscuro);
        localStorage.setItem("tema", tema);
    }

    var temaGuardado = localStorage.getItem("tema") || "auto";
    aplicarTema(temaGuardado);

    var selector = document.getElementById("theme-selector");
    if (selector) {
        selector.value = temaGuardado;
        selector.addEventListener("change", function () { aplicarTema(this.value); });
    }

    window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", function () {
        if (localStorage.getItem("tema") === "auto") {
            aplicarTema("auto");
        }
    });
});

// ---------- Búsqueda y scroll infinito ----------
$(function () {
    var $grid = $("#public_infinite_scroll");
    if ($grid.length === 0) {
        return; // No estamos en la portada
    }

    var url = $grid.data("url");
    var estado = {
        texto: "",
        desde: "",
        hasta: "",
        offset: $grid.children(".news-card").length, // Las 12 que ya vienen del servidor
        ocupado: false,
        hayMas: true
    };

    function mensaje(texto) {
        return $('<div class="portal-mensaje" style="grid-column: 1 / -1; text-align: center; padding: 20px; color: #6b7280;"></div>').text(texto);
    }

    function cargar(reiniciar) {
        if (estado.ocupado || (!reiniciar && !estado.hayMas)) {
            return;
        }
        estado.ocupado = true;

        if (reiniciar) {
            estado.offset = 0;
            estado.hayMas = true;
            $grid.empty().append(mensaje("Buscando noticias..."));
        } else {
            $grid.append(mensaje("Cargando más noticias..."));
        }

        $.getJSON(url, {
            texto: estado.texto,
            desde: estado.desde,
            hasta: estado.hasta,
            offset: estado.offset
        })
        .done(function (r) {
            $grid.find(".portal-mensaje").remove();

            if (r.cantidad === 0 && estado.offset === 0) {
                $grid.append(mensaje("No se encontraron noticias con esos criterios."));
            } else {
                $grid.append(r.html);
            }

            estado.offset += r.cantidad;
            estado.hayMas = r.hayMas;

            if (!r.hayMas && estado.offset > 0) {
                $grid.append(mensaje("Has llegado al final de las noticias."));
            }
        })
        .fail(function (xhr) {
            $grid.find(".portal-mensaje").remove();
            var texto = (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.message)
                ? xhr.responseJSON.message
                : "Ocurrió un error al cargar las noticias.";
            $grid.append(mensaje(texto));
            estado.hayMas = false;
        })
        .always(function () {
            estado.ocupado = false;
        });
    }

    function buscar() {
        estado.texto = String($("#buscar_texto").val() || "").trim();
        estado.desde = $("#buscar_desde").val();
        estado.hasta = $("#buscar_hasta").val();
        cargar(true);
    }

    // "Hasta" solo se habilita si hay "Desde", y no puede ser menor
    $("#buscar_desde").on("change", function () {
        var desde = $(this).val();
        var $hasta = $("#buscar_hasta");
        if (desde) {
            $hasta.prop("disabled", false).attr("min", desde);
            if ($hasta.val() && $hasta.val() < desde) {
                $hasta.val("");
            }
        } else {
            $hasta.prop("disabled", true).val("");
        }
    });

    $("#btn_buscar").on("click", buscar);

    $("#buscar_texto").on("keypress", function (e) {
        if (e.which === 13) {
            buscar();
        }
    });

    $("#btn_limpiar").on("click", function () {
        $("#buscar_texto").val("");
        $("#buscar_desde").val("").trigger("change");
        buscar();
    });

    $(window).on("scroll", function () {
        var faltante = $(document).height() - ($(window).height() + $(window).scrollTop());
        if (faltante < 150) {
            cargar(false);
        }
    });
});
