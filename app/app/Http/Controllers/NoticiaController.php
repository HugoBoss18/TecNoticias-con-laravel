<?php

namespace App\Http\Controllers;

use App\Http\Requests\GuardarNoticiaRequest;
use App\Models\Foto;
use App\Models\Noticia;
use App\Support\LimpiadorHtml;
use App\Support\Miniaturas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Throwable;

class NoticiaController extends Controller
{
    // La extensión sale del tipo REAL del archivo (no del nombre): nunca puede quedar .php
    private const EXTENSIONES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];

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
        $usuario = auth()->user();

        return view('panel.noticias.formulario', [
            'noticia'   => $noticia,
            'modo'      => $modo,
            // Se filtra también al cargar en el editor, por si es una noticia legacy infectada
            'contenido' => LimpiadorHtml::limpiar($noticia->contenido),
            // Datos para publicador.js (se imprimen como JSON escapado)
            'datos'     => [
                'id'   => (int) ($noticia->id_noticia ?? 0),
                'modo' => $modo,
                'urls' => [
                    'previsualizar' => route('noticias.previsualizar'),
                    'guardar'       => route('noticias.guardar'),
                    'panel'         => route('panel'),
                    'defaults'      => route('preferencias.creditos'),
                    'foto'          => route('fotos.update', ['foto' => '__ID__']),
                    'eliminar'      => $noticia->exists ? route('noticias.destroy', $noticia) : null,
                    'placeholder'   => asset('assets/img/placeholder.webp'),
                ],
                'defaults' => [
                    'edicion'    => (string) $usuario->editor,
                    'redaccion'  => (string) $usuario->redactor,
                    'fotografia' => (string) $usuario->fotografo,
                    'webmaster'  => (string) $usuario->webmaster,
                ],
                'fotos' => $noticia->exists
                    ? $noticia->fotos->map(fn (Foto $foto) => [
                        'id'        => (int) $foto->id_foto,
                        'url'       => $foto->url(),
                        'miniatura' => $foto->urlMiniatura(),
                        'pie'       => (string) $foto->pie,
                    ])->values()->all()
                    : [],
                'limites' => [
                    'archivos'   => 20,
                    'bytes'      => 10 * 1024 * 1024,
                    // Todo se envía en una sola petición: no puede pasar de post_max_size
                    'bytesTotal' => $this->limitePeticion(),
                ],
            ],
        ]);
    }

    // Vista previa: valida y devuelve el contenido filtrado por el servidor. NO guarda nada.
    public function previsualizar(GuardarNoticiaRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $temporal = new Noticia();
        $temporal->fecha = $datos['fecha'];

        return response()->json([
            'titulo'    => $datos['titulo'],
            'fecha'     => $temporal->fechaLarga(),
            'contenido' => LimpiadorHtml::limpiar($datos['contenido']),
        ]);
    }

    // "Finalizar y publicar": noticia, pies existentes e imágenes nuevas en una sola transacción
    public function guardar(GuardarNoticiaRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $esNueva = empty($datos['id_noticia']);
        $archivosCreados = [];

        try {
            DB::transaction(function () use ($request, $datos, &$archivosCreados) {
                $noticia = empty($datos['id_noticia'])
                    ? new Noticia()
                    : Noticia::lockForUpdate()->findOrFail($datos['id_noticia']);

                if (! $noticia->exists) {
                    $noticia->leida = 0;
                }
                $this->llenar($noticia, $datos);
                $noticia->habilitada = 1;
                $noticia->save();

                // Solo se actualizan las fotos que pertenecen a esta noticia
                foreach ($datos['pies_existentes'] ?? [] as $item) {
                    Foto::where('id_foto', (int) $item['id_foto'])
                        ->where('id_noticia', $noticia->id_noticia)
                        ->update(['pie' => trim((string) ($item['pie'] ?? ''))]);
                }

                $pies = $datos['pies'] ?? [];
                foreach ($request->file('files', []) as $i => $archivo) {
                    $this->guardarImagen($noticia, $archivo, (string) ($pies[$i] ?? ''), $archivosCreados);
                }
            });
        } catch (Throwable $e) {
            // La base ya hizo rollback: se borran los archivos que alcanzaron a crearse
            foreach ($archivosCreados as $ruta) {
                if (is_file($ruta)) {
                    @unlink($ruta);
                }
            }

            if ($e instanceof ValidationException) {
                throw $e; // 422 con el mensaje en español
            }

            report($e);

            return response()->json([
                'message' => 'No se pudo publicar la noticia por un error del servidor. No se guardó ningún cambio; inténtalo de nuevo.',
            ], 422);
        }

        session()->flash('status', $esNueva
            ? 'La noticia se publicó correctamente.'
            : 'Los cambios de la noticia se publicaron correctamente.');

        return response()->json(['redirect' => route('panel')]);
    }

    private function llenar(Noticia $noticia, array $datos): void
    {
        $noticia->titulo = $datos['titulo'];
        $noticia->introduccion = $datos['introduccion'] ?? '';
        // Se guarda ya filtrado: protege al portal, al carrusel y a new.php
        $noticia->contenido = LimpiadorHtml::limpiar($datos['contenido']);
        $noticia->fecha = $datos['fecha'];
        $noticia->destacada = ! empty($datos['destacada']) ? 1 : 0;

        foreach (['edicion', 'redaccion', 'fotografia', 'webmaster'] as $campo) {
            $noticia->{$campo} = $datos[$campo] ?? '';
        }
    }

    // Registro en tec_fotos + archivo {id_foto}.{ext} + las dos miniaturas legacy
    private function guardarImagen(Noticia $noticia, UploadedFile $archivo, string $pie, array &$archivosCreados): void
    {
        $nombre = $archivo->getClientOriginalName();
        $ext = self::EXTENSIONES[$archivo->getMimeType()] ?? null;

        if (! $ext) {
            throw ValidationException::withMessages([
                'files' => 'La imagen "' . $nombre . '" no es JPG, PNG, GIF ni WEBP. No se guardó ningún cambio.',
            ]);
        }

        // Primero el registro: el nombre del archivo depende de id_foto (formato legacy)
        $foto = new Foto();
        $foto->id_noticia = $noticia->id_noticia;
        $foto->ext = $ext;
        $foto->pie = trim($pie);
        $foto->inicial = 0;
        $foto->save();

        $original = public_path('imagenes_noticias/' . $foto->archivo());
        $mini150 = public_path('imagenes_noticias/thumbnails/' . $foto->archivo());
        $mini190 = public_path('imagenes_noticias/thumbnails_190x80/' . $foto->archivo());
        array_push($archivosCreados, $original, $mini150, $mini190);

        try {
            $archivo->move(dirname($original), basename($original));
            Miniaturas::generar($original, $ext, $mini150, $mini190);
        } catch (Throwable $e) {
            report($e);

            // Los mensajes de Miniaturas ya vienen en español
            $detalle = $e instanceof RuntimeException && ! $e instanceof FileException ? ' ' . $e->getMessage() : '';

            throw ValidationException::withMessages([
                'files' => 'No se pudo procesar la imagen "' . $nombre . '".' . $detalle . ' No se guardó ningún cambio.',
            ]);
        }
    }

    // post_max_size en bytes, con margen para los campos de texto
    private function limitePeticion(): int
    {
        $valor = trim((string) ini_get('post_max_size'));
        $numero = (int) $valor;
        $bytes = match (strtolower(substr($valor, -1))) {
            'g'     => $numero * 1024 ** 3,
            'm'     => $numero * 1024 ** 2,
            'k'     => $numero * 1024,
            default => $numero,
        };

        // 0 = sin límite en PHP
        return $bytes > 0 ? max(0, $bytes - 1024 * 1024) : 0;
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
