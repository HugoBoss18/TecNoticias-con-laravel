// Portal público: galería y selector de tema (antes estaba dentro de tecnoticias.php)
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
