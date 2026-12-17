<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesión - Plataforma de Tec Noticias</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/teclogo76.webp') }}" />
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}" />
</head>
<body>

<div class="split-layout">
    <div class="sidebar">
        <div class="sidebar-content">
            <div class="brand">
                <div class="logo-placeholder" style="margin-bottom: 25px;">
                    <img src="{{ asset('assets/img/teclogo180.webp') }}" alt="Logo ITL" style="max-width: 90px; filter: drop-shadow(0px 4px 6px rgba(0,0,0,0.3));">
                </div>
                <h1 class="serif-title" style="color: white; font-size: 2.2rem; line-height: 1.2; margin-bottom: 15px;">Plataforma de<br>Tec Noticias</h1>
                <p class="brand-subtitle" style="color: #93c5fd; font-size: 1.05rem; line-height: 1.5;">Accede al panel de administración para gestionar las noticias y novedades de tu institución.</p>
            </div>
        </div>
        <div class="sidebar-footer" style="color: #93c5fd; font-size: 0.85rem; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
            <p>© {{ date('Y') }} Tecnológico Nacional de México | ITL.<br>Todos los derechos reservados.</p>
        </div>
    </div>

    <div class="main-content">
        <div class="theme-switcher-login">
            <select id="theme-selector" class="theme-selector">
                <option value="claro">☼ Claro</option>
                <option value="oscuro">☾ Oscuro</option>
                <option value="auto">⊞ Sistema</option>
            </select>
        </div>

        <div class="login-card">
            <h2 class="serif-title" style="font-size: 1.8rem; margin-bottom: 10px;">Inicio de Sesión</h2>
            <p class="subtitle" style="margin-bottom: 30px;">Ingresa tus credenciales de acceso para continuar.</p>

            @if ($errors->any())
                <div style="background-color: #fef2f2; color: #ef4444; border: 1px solid #fecaca; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; font-weight: 500;">
                    ERROR: {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="form-group">
                    <label for="usuario">Usuario</label>
                    <input type="text" name="usuario" id="usuario" value="{{ old('usuario') }}" placeholder="Escribe tu usuario" required autofocus autocomplete="username" />
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" name="password" id="password" placeholder="Escribe tu contraseña" required autocomplete="current-password" />
                </div>

                <button type="submit" class="btn-primary" style="width: 100%; margin-top: 10px;">Entrar al Sistema ➔</button>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('assets/vendor/jquery/jquery-4.0.0.min.js') }}"></script>
<script src="{{ asset('assets/js/admin.js') }}"></script>
</body>
</html>
