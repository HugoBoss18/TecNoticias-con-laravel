<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Administrador') - Plataforma de Tec Noticias</title>
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/teclogo76.webp') }}" />
    @stack('estilos')
</head>
<body class="topbar-layout @yield('clase_body')">

    <header class="topbar">
        <div class="topbar-container">
            <div class="topbar-header-row">
                <a href="{{ route('panel') }}" class="topbar-brand" style="text-decoration: none; color: inherit;">
                    <img src="{{ asset('assets/img/teclogo180.webp') }}" alt="Logo ITL">
                    <div class="brand-titles">
                        <h1>Tec Noticias</h1>
                        <span class="subtitle-desktop">PANEL DE ADMINISTRACIÓN</span>
                    </div>
                </a>
                <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="topbar-nav" aria-label="Abrir menú">☰</button>
            </div>

            <nav class="topbar-nav" id="topbar-nav" aria-label="Navegación principal">
                <a href="{{ route('noticias.crear') }}" class="nav-link publish-link {{ request()->routeIs('noticias.*') ? 'active' : '' }}">+ Nueva Noticia</a>
                <a href="{{ route('panel') }}" class="nav-link {{ request()->routeIs('panel') ? 'active' : '' }}">Noticias</a>
                <a href="{{ route('acerca') }}" class="nav-link {{ request()->routeIs('acerca') ? 'active' : '' }}">Acerca de</a>
                <a href="{{ route('portal') }}" target="_blank" rel="noopener" class="nav-link">Abrir Portal ↗</a>

                <div class="topbar-mobile-actions">
                    <select id="theme-selector" class="theme-selector" aria-label="Selector de tema">
                        <option value="claro">☼ Claro</option>
                        <option value="oscuro">☾ Oscuro</option>
                        <option value="auto">⊞ Sistema</option>
                    </select>

                    {{-- admin.js pide confirmación y envía #form-logout (el logout de Laravel es POST con CSRF) --}}
                    <a href="#" id="btn-logout" class="nav-link logout-link" data-form="form-logout">Cerrar sesión</a>
                </div>
            </nav>
        </div>

        <form id="form-logout" method="POST" action="{{ route('logout') }}" hidden>
            @csrf
        </form>
    </header>

    <script>
    (function () {
        const toggle = document.querySelector(".menu-toggle");
        const nav = document.getElementById("topbar-nav");

        if (!toggle || !nav) return;

        toggle.addEventListener("click", function () {
            const isOpen = toggle.getAttribute("aria-expanded") === "true";
            toggle.setAttribute("aria-expanded", String(!isOpen));
            toggle.setAttribute("aria-label", isOpen ? "Abrir menú" : "Cerrar menú");
            toggle.textContent = isOpen ? "☰" : "×";
            nav.classList.toggle("open", !isOpen);
        });

        nav.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", function () {
                toggle.setAttribute("aria-expanded", "false");
                toggle.setAttribute("aria-label", "Abrir menú");
                toggle.textContent = "☰";
                nav.classList.remove("open");
            });
        });
    })();
    </script>

    <main class="main-container @yield('clase_main')">
        @if (session('status'))
            <div id="aviso-flash" role="status" title="Clic para cerrar" style="background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 500;">
                {{ session('status') }}
            </div>
        @endif

        @yield('contenido')
    </main>

    <footer class="main-footer" style="text-align: center; padding: 40px 20px 20px 20px; margin-top: auto; color: #ffffff; font-size: 0.85rem; background-color: #1e3a8a; border-top: 1px solid #e5e7eb;">
        <p>&copy; {{ date('Y') }} Tec Noticias &middot; Instituto Tecnol&oacute;gico de La Laguna. Todos los derechos reservados.</p>
        <p style="margin-top: 6px; font-size: 0.75rem; color: #bfdbfe;">Plataforma Tec Noticias v2.0</p>
    </footer>

    {{-- Librerías que admin.js necesita antes de cargarse (p. ej. TinyMCE) --}}
    @stack('scripts_previos')
    <script src="{{ asset('assets/vendor/jquery/jquery-4.0.0.min.js') }}"></script>
    <script src="{{ asset('assets/js/admin.js') }}"></script>
    <script>
        // Igual que producción: si el navegador muestra la página desde su caché al regresar, se recarga
        window.addEventListener("pageshow", function (event) {
            if (event.persisted) {
                document.documentElement.style.visibility = "hidden";
                window.location.reload();
            }
        });
    </script>
    @stack('scripts')

    <script>
        // Aviso de "se publicó / se guardó": desaparece solo a los 5 segundos o al hacer clic
        (function () {
            var aviso = document.getElementById("aviso-flash");
            if (!aviso) return;
            aviso.style.cursor = "pointer";
            aviso.style.transition = "opacity .5s ease, max-height .5s ease, margin .5s ease, padding .5s ease";
            aviso.style.overflow = "hidden";
            aviso.style.maxHeight = aviso.scrollHeight + "px";

            function ocultar() {
                aviso.style.opacity = "0";
                aviso.style.maxHeight = "0";
                aviso.style.marginBottom = "0";
                aviso.style.paddingTop = "0";
                aviso.style.paddingBottom = "0";
                setTimeout(function () { aviso.remove(); }, 550);
            }

            var temporizador = setTimeout(ocultar, 5000);
            aviso.addEventListener("click", function () {
                clearTimeout(temporizador);
                ocultar();
            });
        })();
    </script>
</body>
</html>
