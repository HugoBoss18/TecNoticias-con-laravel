<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarNoticiaRequest;
use App\Models\Foto;
use App\Models\Noticia;
use App\Support\LimpiadorHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoticiaController extends Controller
{
    // publicar.php: noticia nueva
    public function crear()
    {
        $noticia = new Noticia();
        $noticia->fecha = now()->toDateString();
        $noticia->destacada = 0;

        return $this->formulario($noticia, 'crear');
    }

    public function editar(Noticia $noticia)
    {
        $noticia->load('fotos');

        return $this->formulario($noticia, 'editar');
    }

    private function formulario(Noticia $noticia, string $modo)
    {
        return view('panel.noticias.formulario', [
            'noticia'   => $noticia,
            'modo'      => $modo,
            // Se filtra también al cargar en el editor, por si es una noticia legacy infectada
            'contenido' => LimpiadorHtml::limpiar($noticia->contenido),
            'usuario'   => auth()->user(),
        ]);
    }

    // Paso 1 (nueva): se crea como borrador
    public function store(GuardarNoticiaRequest $request): JsonResponse
    {
        $noticia = new Noticia();
        $this->llenar($noticia, $request->validated());
        $noticia->habilitada = 0;
        $noticia->leida = 0;
        $noticia->save();

        return response()->json(['id' => $noticia->id_noticia], 201);
    }

    // Paso 1 (existente)
    public function update(GuardarNoticiaRequest $request, Noticia $noticia): JsonResponse
    {
        $this->llenar($noticia, $request->validated());
        $noticia->save();

        return response()->json(['ok' => true]);
    }

    private function llenar(Noticia $noticia, array $datos): void
    {
        $noticia->titulo = $datos['titulo'];
        $noticia->introduccion = $datos['introduccion'] ?? '';
        // Se guarda ya filtrado: protege al portal, al carrusel y a new.php
        $noticia->contenido = LimpiadorHtml::limpiar($datos['contenido'] ?? '');
        $noticia->fecha = $datos['fecha'];
        $noticia->destacada = ! empty($datos['destacada']) ? 1 : 0;
    }

    // Paso 3: datos de redacción
    public function creditos(Request $request, Noticia $noticia): JsonResponse
    {
        $datos = $request->validate([
            'edicion'    => ['nullable', 'string', 'max:60'],
            'redaccion'  => ['nullable', 'string', 'max:60'],
            'fotografia' => ['nullable', 'string', 'max:60'],
            'webmaster'  => ['nullable', 'string', 'max:60'],
        ], [
            '*.max' => 'Cada dato de redacción puede tener máximo 60 caracteres.',
        ]);

        foreach (['edicion', 'redaccion', 'fotografia', 'webmaster'] as $campo) {
            $noticia->{$campo} = $datos[$campo] ?? '';
        }
        $noticia->save();

        return response()->json(['ok' => true]);
    }

    // Paso 4: vista previa generada en el servidor, con el contenido filtrado
    public function vistaPrevia(Noticia $noticia): JsonResponse
    {
        $noticia->load('fotos');

        return response()->json([
            'html' => view('panel.noticias.vista-previa', [
                'noticia'   => $noticia,
                'contenido' => LimpiadorHtml::limpiar($noticia->contenido),
            ])->render(),
        ]);
    }

    public function publicar(Noticia $noticia): JsonResponse
    {
        $noticia->habilitada = 1;
        $noticia->save();

        session()->flash('status', 'La noticia se publicó correctamente.');

        return response()->json(['redirect' => route('panel')]);
    }

    // Elimina la noticia con sus fotos (registros y archivos)
    public function destroy(Noticia $noticia): JsonResponse
    {
        $fotos = Foto::where('id_noticia', $noticia->id_noticia)->get();

        DB::transaction(function () use ($noticia) {
            Foto::where('id_noticia', $noticia->id_noticia)->delete();
            $noticia->delete();
        });

        // Los archivos se borran solo si la base ya se actualizó
        foreach ($fotos as $foto) {
            $foto->borrarArchivos();
        }

        session()->flash('status', 'La noticia se eliminó.');

        return response()->json(['redirect' => route('panel')]);
    }
}
