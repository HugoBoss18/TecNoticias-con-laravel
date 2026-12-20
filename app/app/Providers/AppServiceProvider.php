<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // En XAMPP la carpeta pública (con imagenes_noticias/) está en htdocs/tec_noticias.
        // Así public_path() apunta ahí tanto en la web como en los comandos de artisan.
        if ($ruta = config('app.public_path')) {
            $this->app->usePublicPath($ruta);
        }
    }

    public function boot(): void
    {
        //
    }
}
