@extends('panel.layout')

@section('titulo', 'Cambiar contraseña')

@section('contenido')
    <div class="page-xs">
        <section class="card">
            <header class="account-head">
                <span class="card-head-icon">@include('partials.icono', ['n' => 'candado'])</span>
                <h1 class="page-title">Cambiar contraseña</h1>
                @if (auth()->user()->debe_cambiar_password)
                    <p class="page-subtitle">Por seguridad, debes cambiar tu contraseña temporal antes de continuar.</p>
                @endif
            </header>

            <form method="POST" action="{{ route('password.actualizar') }}" class="account-form">
                @csrf
                @method('PUT')

                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        @include('partials.icono', ['n' => 'alerta'])
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="field">
                    <label for="password_actual">Contraseña actual</label>
                    <input type="password" name="password_actual" id="password_actual" required autocomplete="current-password" />
                </div>

                <div class="field">
                    <label for="password">Nueva contraseña</label>
                    <input type="password" name="password" id="password" required autocomplete="new-password" aria-describedby="password-ayuda" />
                    <span class="field-hint" id="password-ayuda">Mínimo 10 caracteres, con letras y números.</span>
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirmar nueva contraseña</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" />
                </div>

                <button type="submit" class="btn-primary btn-block">Guardar contraseña</button>
            </form>
        </section>
    </div>
@endsection
