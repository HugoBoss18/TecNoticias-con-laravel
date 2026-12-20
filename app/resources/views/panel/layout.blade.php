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
<body class="topbar-layout">

    <header class="topbar">
        <div class="topbar-container">
            <div class="topbar-header-row">
                <a href="{{ route('panel') }}" class="topbar-brand" style="text-decoration: none; color: inherit;">
                    <img src="{{ asset('assets/img/teclogo180.webp') }}" alt="Logo ITL">
                    <div class="brand-titles">
                        <h1>Tec Noticias</h1>
                        <span class="subtitle-desktop">PANEL DE ADMINISTRACION</span>
                    </div>
                </a>

                <select id="theme-selector" class="theme-selector">
                    <option value="claro">☼ Claro</option>
                    <option value="oscuro">☾ Oscuro</option>
                    <option value="auto">⊞ Sistema</option>
                </select>
            </div>

            <nav class="topbar-nav">
                <a href="{{ route('panel') }}" class="nav-link {{ request()->routeIs('panel') ? 'active' : '' }}">Inicio</a>
                <a href="{{ route('noticias.crear') }}" class="nav-link {{ request()->routeIs('noticias.*') ? 'active' : '' }}">Publicar</a>
                <a href="{{ route('acerca') }}" class="nav-link {{ request()->routeIs('acerca') ? 'active' : '' }}">Acerca</a>
                <a href="{{ route('portal') }}" target="_blank" class="nav-link">Portal</a>

                <form id="form-logout" method="POST" action="{{ route('logout') }}" style="display: inline;">
                    @csrf
                    <button type="button" class="nav-link"
                            onclick="confirmarAccion('¿Está seguro de que desea cerrar la sesión?', function () { document.getElementById('form-logout').submit(); })"
                            style="background-color: #ef4444; color: white; border: none; border-radius: 6px; padding: 6px 15px; margin-left: 10px; font-weight: 600; cursor: pointer;">Salir</button>
                </form>
            </nav>
        </div>
    </header>

    <main class="main-container">
        @if (session('status'))
            <div style="background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px; font-weight: 500;">
                {{ session('status') }}
            </div>
        @endif

        @yield('contenido')
    </main>

    <footer class="main-footer" style="text-align: center; padding: 40px 20px 20px 20px; margin-top: auto; color: #ffffff; font-size: 0.85rem; background-color: #1e3a8a; border-top: 1px solid #e5e7eb;">
        <p>Plataforma Tec Noticias v2.0 &mdash; Instituto Tecnológico de La Laguna</p>
    </footer>

    {{-- Librerías que admin.js necesita antes de cargarse (p. ej. TinyMCE) --}}
    @stack('scripts_previos')
    <script src="{{ asset('assets/vendor/jquery/jquery-4.0.0.min.js') }}"></script>
    <script src="{{ asset('assets/js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
