<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuscarNoticiasRequest;
use App\Models\Noticia;
use App\Support\LimpiadorHtml;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    private const POR_PAGINA = 12;

    // Una sola URL como el original: sin ?idn = portada, con ?idn = artículo
    public function index(Request $request)
    {
        $idn = $request->integer('idn');

        return $idn > 0 ? $this->articulo($idn) : $this->portada();
    }

    // Búsqueda pública: siempre solo noticias publicadas, aunque manden "estado"
    public function buscar(BuscarNoticiasRequest $request): JsonResponse
    {
        $datos = $request->validated();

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
