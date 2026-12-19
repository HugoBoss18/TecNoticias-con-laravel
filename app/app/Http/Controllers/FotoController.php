<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use App\Models\Noticia;
use App\Support\Miniaturas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;

class FotoController extends Controller
{
    // La extensión sale del tipo REAL del archivo (no del nombre): nunca puede quedar .php
    private const EXTENSIONES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
    ];

    // Paso 2: subida múltiple (reemplaza a ajax/upload.php)
    public function store(Request $request, Noticia $noticia): JsonResponse
    {
        $request->validate([
            'files'   => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'mimetypes:image/jpeg,image/png,image/gif', 'max:10240', 'dimensions:max_width=10000,max_height=10000'],
        ], [
            'files.required'     => 'Selecciona al menos una imagen.',
            'files.max'          => 'Puedes subir máximo 20 imágenes a la vez.',
            'files.*.file'       => 'Uno de los archivos no se recibió correctamente.',
            'files.*.uploaded'   => 'Una de las imágenes no se pudo subir (puede ser demasiado pesada).',
            'files.*.mimetypes'  => 'Solo se permiten imágenes JPG, PNG o GIF.',
            'files.*.max'        => 'Cada imagen puede pesar máximo 10 MB.',
            'files.*.dimensions' => 'La imagen es demasiado grande (máximo 10,000 px por lado).',
        ]);

        $guardadas = [];

        foreach ($request->file('files') as $archivo) {
            try {
                $guardadas[] = $this->guardar($noticia, $archivo);
            } catch (Throwable $e) {
                report($e);

                // Las que ya se guardaron se regresan para mostrarlas
                return response()->json([
                    'message'  => 'No se pudo procesar "' . $archivo->getClientOriginalName() . '". '
                        . ($e instanceof RuntimeException ? $e->getMessage() . ' ' : '')
                        . (count($guardadas) ? 'Las imágenes anteriores sí se guardaron.' : ''),
                    'html'     => $this->tarjetas($guardadas),
                    'cantidad' => count($guardadas),
                ], 422);
            }
        }

        return response()->json([
            'html'     => $this->tarjetas($guardadas),
            'cantidad' => count($guardadas),
        ]);
    }

    private function guardar(Noticia $noticia, UploadedFile $archivo): Foto
    {
        $ext = self::EXTENSIONES[$archivo->getMimeType()] ?? null;
        if (! $ext) {
            throw new RuntimeException('Formato no permitido.');
        }

        // Primero el registro: el nombre del archivo depende de id_foto (formato legacy)
        $foto = new Foto();
        $foto->id_noticia = $noticia->id_noticia;
        $foto->ext = $ext;
        $foto->pie = '';
        $foto->inicial = 0;
        $foto->save();

        try {
            $archivo->move(public_path('imagenes_noticias'), $foto->archivo());

            Miniaturas::generar(
                public_path('imagenes_noticias/' . $foto->archivo()),
                $foto->ext,
                public_path('imagenes_noticias/thumbnails/' . $foto->archivo()),
                public_path('imagenes_noticias/thumbnails_190x80/' . $foto->archivo())
            );
        } catch (Throwable $e) {
            // Si algo falla, no se deja un registro huérfano
            $foto->borrarArchivos();
            $foto->delete();
            throw $e;
        }

        return $foto;
    }

    private function tarjetas(array $fotos): string
    {
        return view('panel.noticias.partials.fotos', ['fotos' => collect($fotos)])->render();
    }

    // Pie de foto (reemplaza foto_update de ajax/process_images.php)
    public function update(Request $request, Foto $foto): JsonResponse
    {
        $datos = $request->validate([
            'pie' => ['nullable', 'string', 'max:255'],
        ], [
            'pie.max' => 'El pie de foto puede tener máximo 255 caracteres.',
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
