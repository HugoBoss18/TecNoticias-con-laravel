<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MigrarUsuariosLegacy extends Command
{
    protected $signature = 'tecnoticias:migrar-usuarios';

    protected $description = 'Crea los usuarios del panel a partir de tec_config, con contraseña temporal';

    public function handle(): int
    {
        $filas = [];

        foreach (DB::table('tec_config')->orderBy('id')->get() as $legacy) {
            $usuario = trim((string) $legacy->usuario);

            if ($usuario === '') {
                continue;
            }

            if (User::where('usuario', $usuario)->exists()) {
                $this->warn("El usuario '{$usuario}' ya existe; no se modificó.");
                continue;
            }

            // La contraseña de tec_config NO se copia: estaba en texto plano y ya circuló
            $temporal = Str::password(14, symbols: false);

            User::create([
                'name'                  => $usuario,
                'usuario'               => $usuario,
                'password'              => $temporal,
                'debe_cambiar_password' => true,
                'editor'                => $this->limpiar($legacy->editor),
                'redactor'              => $this->limpiar($legacy->redactor),
                'fotografo'             => $this->limpiar($legacy->fotografo),
                'webmaster'             => $this->limpiar($legacy->webmaster),
            ]);

            $filas[] = [$usuario, $temporal];
        }

        if ($filas === []) {
            $this->info('No se creó ningún usuario.');

            return self::SUCCESS;
        }

        $this->table(['Usuario', 'Contraseña temporal'], $filas);
        $this->warn('Anótalas ahora: no se vuelven a mostrar. Se pedirá cambiarlas en el primer acceso.');

        return self::SUCCESS;
    }

    // Quita etiquetas HTML y código PHP incrustado (como el encontrado en tec_config)
    private function limpiar(?string $valor): ?string
    {
        $valor = trim(strip_tags((string) $valor));

        return $valor === '' ? null : mb_substr($valor, 0, 60);
    }
}
