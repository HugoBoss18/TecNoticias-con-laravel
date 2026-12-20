<?php

namespace App\Console\Commands;

use App\Models\Foto;
use App\Models\Noticia;
use App\Support\LimpiadorHtml;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LimpiarDatos extends Command
{
    protected $signature = 'tecnoticias:limpiar-datos
                            {--aplicar : Limpia el contenido peligroso y los valores con código en tec_config}
                            {--borrar-huerfanas : Borra los registros y archivos de fotos que no pertenecen a ninguna noticia}';

    protected $description = 'Reporta (y opcionalmente corrige) problemas en los datos legacy';

    // Etiquetas y atributos que nunca deberían estar en el contenido de una noticia
    private const PATRON_PELIGROSO = '<script|<iframe|<object|<embed|javascript:|[[:space:]]on[a-z]+[[:space:]]*=';

    private const CAMPOS_CONFIG = ['editor', 'redactor', 'fotografo', 'webmaster'];

    public function handle(): int
    {
        $aplicar = (bool) $this->option('aplicar');
        $borrarHuerfanas = (bool) $this->option('borrar-huerfanas');

        $this->newLine();
        $this->info($aplicar || $borrarHuerfanas
            ? '=== Limpieza de datos ==='
            : '=== Reporte de datos (modo solo lectura: no se cambia nada) ===');

        $infectadas = $this->reportarInfectadas();
        $config = $this->reportarConfig();
        $huerfanas = $this->reportarHuerfanas();
        $this->reportarVacias();
        $this->reportarFechasInvalidas();
        $this->reportarDuplicados();

        if (! $aplicar && ! $borrarHuerfanas) {
            $this->newLine();
            $this->comment('Para limpiar el contenido peligroso y tec_config:  php artisan tecnoticias:limpiar-datos --aplicar');
            $this->comment('Para borrar las fotos huérfanas:                    php artisan tecnoticias:limpiar-datos --borrar-huerfanas');

            return self::SUCCESS;
        }

        if ($aplicar) {
            $this->aplicarLimpieza($infectadas, $config);
        }

        if ($borrarHuerfanas) {
            $this->borrarHuerfanas($huerfanas);
        }

        return self::SUCCESS;
    }

    // ---------- Reportes ----------

    private function reportarInfectadas()
    {
        $noticias = Noticia::whereRaw('contenido REGEXP ?', [self::PATRON_PELIGROSO])
            ->orderBy('id_noticia')
            ->get(['id_noticia', 'titulo', 'fecha', 'habilitada', 'contenido']);

        $this->newLine();
        $this->line("<options=bold>1. Noticias con código peligroso (script, iframe, eventos on...): {$noticias->count()}</>");

        if ($noticias->isNotEmpty()) {
            $this->table(['ID', 'Fecha', 'Estado', 'Título'], $noticias->map(fn ($n) => [
                $n->id_noticia,
                $n->fecha,
                (int) $n->habilitada === 1 ? 'Publicada' : 'Borrador',
                Str::limit((string) $n->titulo, 55),
            ]));
        }

        return $noticias;
    }

    private function reportarConfig()
    {
        $filas = DB::table('tec_config')
            ->where(function ($q) {
                foreach (self::CAMPOS_CONFIG as $campo) {
                    $q->orWhere($campo, 'like', '%<%');
                }
            })
            ->get(array_merge(['id', 'usuario'], self::CAMPOS_CONFIG));

        $this->newLine();
        $this->line("<options=bold>2. Registros de tec_config con código en los créditos: {$filas->count()}</>");

        foreach ($filas as $fila) {
            foreach (self::CAMPOS_CONFIG as $campo) {
                if (str_contains((string) $fila->{$campo}, '<')) {
                    $this->line("   - usuario '{$fila->usuario}', campo '{$campo}'");
                }
            }
        }

        return $filas;
    }

    private function reportarHuerfanas()
    {
        $fotos = Foto::whereDoesntHave('noticia')->orderBy('id_foto')->get();
        $sinNoticia = $fotos->where('id_noticia', 0)->count();

        $this->newLine();
        $this->line("<options=bold>3. Fotos huérfanas (su noticia no existe): {$fotos->count()}</>");
        $this->line("   - Con id_noticia = 0: {$sinNoticia}");
        $this->line('   - De noticias que se borraron: ' . ($fotos->count() - $sinNoticia));

        return $fotos;
    }

    private function reportarVacias(): void
    {
        $noticias = Noticia::where(function ($q) {
            $q->whereRaw("TRIM(titulo) = ''")->orWhereRaw("TRIM(contenido) = ''");
        })->orderBy('id_noticia')->get(['id_noticia', 'titulo', 'contenido', 'habilitada']);

        $this->newLine();
        $this->line("<options=bold>4. Noticias sin título o sin contenido: {$noticias->count()} (solo reporte)</>");

        if ($noticias->isNotEmpty()) {
            $this->table(['ID', 'Estado', 'Falta'], $noticias->map(fn ($n) => [
                $n->id_noticia,
                (int) $n->habilitada === 1 ? 'Publicada' : 'Borrador',
                trim((string) $n->titulo) === '' ? 'título' . (trim((string) $n->contenido) === '' ? ' y contenido' : '') : 'contenido',
            ]));
        }
    }

    private function reportarFechasInvalidas(): void
    {
        $noticias = Noticia::whereRaw('YEAR(fecha) = 0')->orderBy('id_noticia')->get(['id_noticia', 'titulo', 'habilitada']);

        $this->newLine();
        $this->line("<options=bold>5. Noticias con fecha 0000-00-00: {$noticias->count()} (solo reporte)</>");

        foreach ($noticias as $n) {
            $estado = (int) $n->habilitada === 1 ? 'Publicada' : 'Borrador';
            $this->line("   - ID {$n->id_noticia} ({$estado}): " . Str::limit((string) $n->titulo ?: '(sin título)', 55));
        }
    }

    private function reportarDuplicados(): void
    {
        $grupos = Noticia::selectRaw('LOWER(TRIM(titulo)) AS t, COUNT(*) AS veces')
            ->whereRaw("TRIM(titulo) <> ''")
            ->groupByRaw('LOWER(TRIM(titulo))')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        $this->newLine();
        $this->line("<options=bold>6. Títulos repetidos: {$grupos->count()} títulos aparecen más de una vez (solo reporte)</>");
    }

    // ---------- Cambios ----------

    private function aplicarLimpieza($infectadas, $config): void
    {
        if ($infectadas->isEmpty() && $config->isEmpty()) {
            $this->newLine();
            $this->info('No hay contenido peligroso ni créditos con código: nada que limpiar.');

            return;
        }

        $this->newLine();
        if (! $this->confirm("Se limpiarán {$infectadas->count()} noticia(s) y {$config->count()} registro(s) de tec_config. ¿Continuar?")) {
            $this->warn('Cancelado: no se cambió nada.');

            return;
        }

        $respaldo = $this->guardarRespaldo('limpieza', [
            'noticias'   => $infectadas->map(fn ($n) => ['id_noticia' => $n->id_noticia, 'contenido' => $n->contenido])->values(),
            'tec_config' => $config->map(fn ($f) => (array) $f)->values(),
        ]);
        $this->line("Respaldo de los valores originales: {$respaldo}");

        DB::transaction(function () use ($infectadas, $config) {
            foreach ($infectadas as $noticia) {
                $noticia->contenido = LimpiadorHtml::limpiar($noticia->contenido);
                $noticia->save();
            }

            foreach ($config as $fila) {
                $cambios = [];
                foreach (self::CAMPOS_CONFIG as $campo) {
                    if (str_contains((string) $fila->{$campo}, '<')) {
                        $limpio = trim(strip_tags((string) $fila->{$campo}));
                        $cambios[$campo] = $limpio === '' ? null : $limpio;
                    }
                }
                DB::table('tec_config')->where('id', $fila->id)->update($cambios);
            }
        });

        $restantes = Noticia::whereRaw('contenido REGEXP ?', [self::PATRON_PELIGROSO])->count();
        $this->info("Listo. Noticias limpiadas: {$infectadas->count()}. Noticias con código peligroso que quedan: {$restantes}.");
    }

    private function borrarHuerfanas($fotos): void
    {
        if ($fotos->isEmpty()) {
            $this->newLine();
            $this->info('No hay fotos huérfanas.');

            return;
        }

        $this->newLine();
        if (! $this->confirm("Se borrarán {$fotos->count()} registro(s) de tec_fotos y sus archivos (original y miniaturas). ¿Continuar?")) {
            $this->warn('Cancelado: no se borró nada.');

            return;
        }

        $respaldo = $this->guardarRespaldo('fotos-huerfanas', $fotos->map(fn ($f) => [
            'id_foto' => $f->id_foto, 'id_noticia' => $f->id_noticia, 'ext' => $f->ext, 'pie' => $f->pie,
        ])->values());
        $this->line("Respaldo de los registros: {$respaldo}");

        $archivos = 0;
        foreach ($fotos as $foto) {
            if (is_file(public_path('imagenes_noticias/' . $foto->archivo()))) {
                $archivos++;
            }
            $foto->delete();
            $foto->borrarArchivos();
        }

        $this->info("Listo. Registros borrados: {$fotos->count()}. Archivos originales encontrados y borrados: {$archivos}.");
    }

    private function guardarRespaldo(string $nombre, $datos): string
    {
        $carpeta = storage_path('app/respaldos');
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $ruta = $carpeta . '/' . $nombre . '-' . now()->format('Ymd-His') . '.json';
        file_put_contents($ruta, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $ruta;
    }
}
