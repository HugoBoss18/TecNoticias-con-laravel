<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión - Plataforma de Tec Noticias</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/teclogo76.webp') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" />
</head>
<body class="login-page">

<div class="login-layout">
    <aside class="login-brand">
        <div class="login-brand-content">
            <img src="{{ asset('assets/img/teclogo180.webp') }}" alt="Logo del Instituto Tecnológico de La Laguna" class="login-logo" width="88" height="88">
            <span class="eyebrow">Instituto Tecnológico de La Laguna</span>
            <h1 class="login-title">Plataforma de<br>Tec Noticias</h1>
            <p class="login-subtitle">Accede al panel de administración para gestionar las noticias y novedades de tu institución.</p>

            <ul class="login-features">
                <li>@include('partials.icono', ['n' => 'documento', 't' => 24]) Redacta y edita noticias</li>
                <li>@include('partials.icono', ['n' => 'imagen', 't' => 24]) Administra galerías de imágenes</li>
                <li>@include('partials.icono', ['n' => 'ojo', 't' => 24]) Revisa la vista previa antes de publicar</li>
            </ul>
        </div>

        <div class="login-brand-footer">
            <p>© {{ date('Y') }} Tecnológico Nacional de México | ITL.<br>Todos los derechos reservados.</p>
        </div>
    </aside>

    <main class="login-main">
        <div class="theme-switcher-login">
            <label class="theme-field">
                <span class="sr-only">Tema de color</span>
                <select id="theme-selector" class="theme-selector" aria-label="Selector de tema">
                    <option value="claro">☼ Claro</option>
                    <option value="oscuro">☾ Oscuro</option>
                    <option value="auto">⊞ Sistema</option>
                </select>
            </label>
        </div>

        <div class="login-card">
            <h2 class="login-card-title">Inicio de Sesión</h2>
            <p class="login-card-subtitle">Ingresa tus credenciales de acceso para continuar.</p>

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    @include('partials.icono', ['n' => 'alerta'])
                    <span><strong>ERROR:</strong> {{ $errors->first() }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="login-form">
                @csrf
                <div class="field">
                    <label for="usuario">Usuario</label>
                    <div class="input-icon">
                        @include('partials.icono', ['n' => 'usuario', 't' => 18])
                        <input type="text" name="usuario" id="usuario" value="{{ old('usuario') }}" placeholder="Escribe tu usuario" required autofocus autocomplete="username" />
                    </div>
                </div>

                <div class="field">
                    <label for="password">Contraseña</label>
                    <div class="input-icon">
                        @include('partials.icono', ['n' => 'candado', 't' => 18])
                        <input type="password" name="password" id="password" placeholder="Escribe tu contraseña" required autocomplete="current-password" />
                    </div>
                </div>

                <button type="submit" class="btn-primary btn-block">Entrar al Sistema ➔</button>
            </form>
        </div>
    </main>
</div>

<script src="{{ asset('assets/vendor/jquery/jquery-4.0.0.min.js') }}"></script>
<script src="{{ asset('assets/js/admin.js') }}"></script>
</body>
</html>
