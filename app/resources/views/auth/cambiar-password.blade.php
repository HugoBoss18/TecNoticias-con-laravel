@extends('panel.layout')

@section('titulo', 'Cambiar contraseña')

@section('contenido')
    <div class="result-card" style="padding: 40px; max-width: 560px; margin: 0 auto;">
        <h2 class="serif-title dark">Cambiar contraseña</h2>

        @if (auth()->user()->debe_cambiar_password)
            <p class="subtitle" style="margin-bottom: 25px;">Por seguridad, debes cambiar tu contraseña temporal antes de continuar.</p>
        @endif

        @if ($errors->any())
            <div style="background-color: #fef2f2; color: #ef4444; border: 1px solid #fecaca; padding: 12px 15px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem;">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('password.actualizar') }}">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="password_actual">Contraseña actual</label>
                <input type="password" name="password_actual" id="password_actual" required autocomplete="current-password" />
            </div>

            <div class="form-group">
                <label for="password">Nueva contraseña</label>
                <input type="password" name="password" id="password" required autocomplete="new-password" />
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirmar nueva contraseña</label>
                <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" />
            </div>

            <p style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 20px;">Mínimo 10 caracteres, con letras y números.</p>

            <button type="submit" class="btn-primary" style="width: 100%;">Guardar contraseña</button>
        </form>
    </div>
@endsection
