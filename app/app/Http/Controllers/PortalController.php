<?php

namespace App\Http\Controllers;

use App\Models\Noticia;
use App\Support\LimpiadorHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PortalController extends Controller
{
    private const POR_PAGINA = 12;

    // Una sola URL como el original: sin ?idn = portada, con ?idn = artículo
    public function index(Request $request)
    {
        $idn = $request->integer('idn');

        return $idn > 0 ? $this->articulo($idn) : $this->portada();
    }

    // Búsqueda y scroll infinito (reemplaza a ajax/search.php en modo público)
    public function buscar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'texto'  => ['nullable', 'string', 'max:100'],
            'desde'  => ['nullable', 'date_format:Y-m-d'],
            'hasta'  => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('desde'), 'after_or_equal:desde')],
            'offset' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [
            'hasta.after_or_equal' => 'La fecha "Hasta" no puede ser anterior a la fecha "Desde".',
            'desde.date_format'    => 'La fecha "Desde" no es válida.',
            'hasta.date_format'    => 'La fecha "Hasta" no es válida.',
            'texto.max'            => 'El texto de búsqueda es demasiado largo.',
        ]);

        // Se pide uno extra para saber si quedan más sin hacer otra consulta
        $noticias = Noticia::publicadas()
            ->buscar($datos['texto'] ?? null, $datos['desde'] ?? null, $datos['hasta'] ?? null)
            ->with('portada')
            ->orderByDesc('id_noticia')
            ->offset($datos['offset'] ?? 0)
            ->limit(self::POR_PAGINA + 1)
            ->get(['id_noticia', 'titulo', 'introduccion', 'fecha']);

        $hayMas = $noticias->count() > self::POR_PAGINA;
        $noticias = $noticias->take(self::POR_PAGINA);

        return response()->json([
            'html'     => view('portal.partials.tarjetas', compact('noticias'))->render(),
            'cantidad' => $noticias->count(),
            'hayMas'   => $hayMas,
        ]);
    }

    private function portada()
    {
        $noticias = Noticia::publicadas()
            ->with('portada')
            ->orderByDesc('id_noticia')
            ->limit(self::POR_PAGINA)
            ->get(['id_noticia', 'titulo', 'introduccion', 'fecha']);

        return view('portal.portada', compact('noticias'));
    }

    private function articulo(int $idn)
    {
        $noticia = Noticia::publicadas()->with('fotos')->find($idn);

        // Igual que el original: si no existe o es borrador, regresa a la portada
        if (! $noticia) {
            return redirect()->route('portal');
        }

        return view('portal.articulo', [
            'noticia'   => $noticia,
            'contenido' => LimpiadorHtml::limpiar($noticia->contenido),
            'anterior'  => $noticia->anterior(),
            'siguiente' => $noticia->siguiente(),
        ]);
    }
}
