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
}
