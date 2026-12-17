<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Portal de Noticias') - Tec Noticias</title>

    <link rel="stylesheet" href="{{ asset('assets/vendor/fancybox/fancybox.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/portal.css') }}" />
    <link rel="icon" type="image/png" href="{{ asset('assets/img/teclogo76.webp') }}" />
</head>
<body>

    <header class="public-header">
        <a href="{{ route('portal') }}" style="text-decoration: none; display: inline-block;">
            <img src="{{ asset('assets/img/teclogo180.webp') }}" alt="Logo ITL">
            <h1>Tec Noticias</h1>
        </a>

        <select id="theme-selector" class="theme-selector">
            <option value="claro">☼ Claro</option>
            <option value="oscuro">☾ Oscuro</option>
            <option value="auto">⊞ Sistema</option>
        </select>
    </header>

    <main class="portal-container">
        @yield('contenido')
    </main>

    <footer style="text-align: center; padding: 40px 20px; color: var(--text-muted); font-size: 0.9rem;">
        <p>© {{ date('Y') }} Tecnológico Nacional de México | Instituto Tecnológico de La Laguna.</p>
    </footer>

    <script src="{{ asset('assets/vendor/jquery/jquery-4.0.0.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/fancybox/fancybox.umd.js') }}"></script>
    <script src="{{ asset('assets/js/portal.js') }}"></script>
    @stack('scripts')
</body>
</html>
