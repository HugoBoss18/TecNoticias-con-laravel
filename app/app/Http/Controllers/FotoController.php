<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// Fotos ya guardadas. Las nuevas se guardan junto con la noticia en NoticiaController::guardar
class FotoController extends Controller
{
    // Pie de foto (reemplaza foto_update de ajax/process_images.php)
    public function update(Request $request, Foto $foto): JsonResponse
    {
        $datos = $request->validate([
            'pie' => ['nullable', 'string', 'max:255'],
        ], [
            'pie.string' => 'El pie de foto no es válido.',
            'pie.max'    => 'El pie de foto puede tener máximo 255 caracteres.',
        ]);

        $foto->pie = $datos['pie'] ?? '';
        $foto->save();

        return response()->json(['ok' => true]);
    }

    // Borrado (reemplaza foto_delete): la extensión se toma de la base, no del navegador
    public function destroy(Foto $foto): JsonResponse
    {
        $foto->delete();
        $foto->borrarArchivos();

        return response()->json(['ok' => true]);
    }
}
