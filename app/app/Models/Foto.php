<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Foto extends Model
{
    protected $table = 'tec_fotos';
    protected $primaryKey = 'id_foto';
    public $timestamps = false;

    public function noticia(): BelongsTo
    {
        return $this->belongsTo(Noticia::class, 'id_noticia', 'id_noticia');
    }

    // Formato legacy obligatorio: {id_foto}.{ext}
    public function archivo(): string
    {
        return $this->id_foto . '.' . $this->ext;
    }

    public function url(): string
    {
        return asset('imagenes_noticias/' . $this->archivo());
    }

    public function urlMiniatura(): string
    {
        return asset('imagenes_noticias/thumbnails/' . $this->archivo());
    }

    // Borra el original y las dos miniaturas legacy (si existen)
    public function borrarArchivos(): void
    {
        // La extensión viene de la base; se valida por si hay datos raros
        if (! preg_match('/^[a-z0-9]{2,5}$/i', (string) $this->ext)) {
            return;
        }

        foreach (['', 'thumbnails/', 'thumbnails_190x80/'] as $carpeta) {
            $ruta = public_path('imagenes_noticias/' . $carpeta . $this->archivo());
            if (is_file($ruta)) {
                @unlink($ruta);
            }
        }
    }
}
