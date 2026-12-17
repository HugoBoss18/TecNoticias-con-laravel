<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PasswordController extends Controller
{
    public function editar()
    {
        return view('auth.cambiar-password');
    }

    public function actualizar(Request $request)
    {
        $request->validate([
            'password_actual' => ['required', 'current_password'],
            'password'        => ['required', 'confirmed', 'min:10', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'different:password_actual'],
        ], [
            'password_actual.required'         => 'Escribe tu contraseña actual.',
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.required'                => 'Escribe la nueva contraseña.',
            'password.confirmed'               => 'La confirmación no coincide con la nueva contraseña.',
            'password.min'                     => 'La nueva contraseña debe tener al menos 10 caracteres.',
            'password.regex'                   => 'La nueva contraseña debe incluir letras y números.',
            'password.different'               => 'La nueva contraseña debe ser distinta de la actual.',
        ]);

        $usuario = $request->user();
        $usuario->password = $request->input('password');
        $usuario->debe_cambiar_password = false;
        $usuario->save();

        $request->session()->regenerate();

        return redirect()->route('panel')->with('status', 'Tu contraseña se actualizó correctamente.');
    }
}
