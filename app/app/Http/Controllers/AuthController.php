<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function mostrarLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $datos = $request->validate([
            'usuario'  => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'usuario.required'  => 'Escribe tu usuario.',
            'password.required' => 'Escribe tu contraseña.',
        ]);

        if (! Auth::attempt(['usuario' => $datos['usuario'], 'password' => $datos['password']])) {
            return back()
                ->withErrors(['usuario' => 'Usuario o contraseña incorrectos.'])
                ->onlyInput('usuario');
        }

        // Evita fijación de sesión (igual que session_regenerate_id del sistema actual)
        $request->session()->regenerate();

        return redirect()->intended(route('panel'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
