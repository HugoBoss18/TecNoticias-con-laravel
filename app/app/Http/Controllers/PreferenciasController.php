<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreferenciasController extends Controller
{
    // "Guardar defaults": créditos predeterminados del usuario (antes en tec_config)
    public function creditos(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'edicion'    => ['nullable', 'string', 'max:60'],
            'redaccion'  => ['nullable', 'string', 'max:60'],
            'fotografia' => ['nullable', 'string', 'max:60'],
            'webmaster'  => ['nullable', 'string', 'max:60'],
        ], [
            '*.max' => 'Cada dato de redacción puede tener máximo 60 caracteres.',
        ]);

        $request->user()->update([
            'editor'    => $datos['edicion'] ?? null,
            'redactor'  => $datos['redaccion'] ?? null,
            'fotografo' => $datos['fotografia'] ?? null,
            'webmaster' => $datos['webmaster'] ?? null,
        ]);

        return response()->json(['ok' => true]);
    }
}
