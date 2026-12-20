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
<body class="portal-page">

    <a href="#contenido" class="skip-link">Saltar al contenido</a>

    <header class="public-header">
        <div class="masthead">
            <a href="{{ route('portal') }}" class="masthead-brand">
                <img src="{{ asset('assets/img/teclogo180.webp') }}" alt="Logo del Instituto Tecnológico de La Laguna" width="56" height="56">
                <span class="masthead-titles">
                    <span class="masthead-title">Tec Noticias</span>
                    <span class="masthead-sub">Instituto Tecnológico de La Laguna</span>
                </span>
            </a>

            <div class="masthead-tools">
                <label class="theme-field">
                    <span class="sr-only">Tema de color</span>
                    <select id="theme-selector" class="theme-selector" aria-label="Selector de tema">
                        <option value="claro">☼ Claro</option>
                        <option value="oscuro">☾ Oscuro</option>
                        <option value="auto">⊞ Sistema</option>
                    </select>
                </label>
            </div>
        </div>
    </header>

    <main id="contenido" class="portal-container" tabindex="-1">
        @yield('contenido')
    </main>

    <footer class="public-footer">
        <div class="public-footer-inner">
            <img src="{{ asset('assets/img/teclogo76.webp') }}" alt="" width="36" height="36">
            <p>© {{ date('Y') }} Tecnológico Nacional de México | Instituto Tecnológico de La Laguna.</p>
        </div>
    </footer>

    <script src="{{ asset('assets/vendor/jquery/jquery-4.0.0.min.js') }}"></script>
    <script src="{{ asset('assets/vendor/fancybox/fancybox.umd.js') }}"></script>
    <script src="{{ asset('assets/js/portal.js') }}"></script>
    @stack('scripts')
</body>
</html>
