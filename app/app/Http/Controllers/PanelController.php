<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuscarNoticiasRequest;
use App\Models\Noticia;
use Illuminate\Http\JsonResponse;

class PanelController extends Controller
{
    private const POR_PAGINA = 10; // Igual que el index.php original
    private const COLUMNAS = ['id_noticia', 'titulo', 'introduccion', 'fecha', 'habilitada'];

    public function index()
    {
        $noticias = Noticia::where('habilitada', 1)
            ->orderByDesc('id_noticia')
            ->limit(self::POR_PAGINA)
            ->get(self::COLUMNAS);

        return view('panel.index', compact('noticias'));
    }

    // Reemplaza a ajax/search.php en modo admin (ahora sí requiere sesión)
    public function buscar(BuscarNoticiasRequest $request): JsonResponse
    {
        $datos = $request->validated();
        $estado = (int) ($datos['estado'] ?? 1); // 1 = publicadas, 0 = borradores

        $noticias = Noticia::where('habilitada', $estado)
            ->buscar($datos['texto'] ?? null, $datos['desde'] ?? null, $datos['hasta'] ?? null)
            ->orderByDesc('id_noticia')
            ->offset($datos['offset'] ?? 0)
            ->limit(self::POR_PAGINA + 1)
            ->get(self::COLUMNAS);

        $hayMas = $noticias->count() > self::POR_PAGINA;
        $noticias = $noticias->take(self::POR_PAGINA);

        return response()->json([
            'html'     => view('panel.partials.filas', compact('noticias'))->render(),
            'cantidad' => $noticias->count(),
            'hayMas'   => $hayMas,
        ]);
    }
}
