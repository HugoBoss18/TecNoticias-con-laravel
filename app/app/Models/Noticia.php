<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Noticia extends Model
{
    // Tabla legacy: se usa tal cual porque el carrusel del Tec la lee directo
    protected $table = 'tec_noticias';
    protected $primaryKey = 'id_noticia';
    public $timestamps = false;

    public function fotos(): HasMany
    {
        return $this->hasMany(Foto::class, 'id_noticia', 'id_noticia')->orderBy('id_foto');
    }

    // Foto de la tarjeta: la de menor id, igual que el portal actual
    public function portada(): HasOne
    {
        return $this->hasOne(Foto::class, 'id_noticia', 'id_noticia')->oldestOfMany('id_foto');
    }

    public function scopePublicadas(Builder $query): Builder
    {
        return $query->where('habilitada', 1);
    }

    // Misma lógica del sistema actual: "desde" solo = día exacto, ambos = rango, "hasta" solo = límite
    public function scopeBuscar(Builder $query, ?string $texto, ?string $desde, ?string $hasta): Builder
    {
        if (filled($texto)) {
            $like = '%' . addcslashes($texto, '%_\\') . '%';
            $query->where(fn (Builder $q) => $q->where('titulo', 'like', $like)
                ->orWhere('introduccion', 'like', $like));
        }

        if ($desde && ! $hasta) {
            $query->where('fecha', $desde);
        } elseif ($desde && $hasta) {
            $query->whereBetween('fecha', [$desde, $hasta]);
        } elseif (! $desde && $hasta) {
            $query->where('fecha', '<=', $hasta);
        }

        return $query;
    }

    public function anterior(): ?self
    {
        return self::publicadas()
            ->where('id_noticia', '<', $this->id_noticia)
            ->orderByDesc('id_noticia')
            ->first(['id_noticia', 'titulo']);
    }

    public function siguiente(): ?self
    {
        return self::publicadas()
            ->where('id_noticia', '>', $this->id_noticia)
            ->orderBy('id_noticia')
            ->first(['id_noticia', 'titulo']);
    }

    // Hay registros legacy con fecha 0000-00-00: se tratan como "sin fecha"
    private function fechaCarbon(): ?Carbon
    {
        if (empty($this->fecha) || $this->fecha === '0000-00-00') {
            return null;
        }

        return Carbon::createFromFormat('Y-m-d', $this->fecha)->startOfDay();
    }

    public function fechaCorta(): string
    {
        return $this->fechaCarbon()?->format('d/m/Y') ?? '';
    }

    // "14 de abril de 2026" (en español, a diferencia del sistema actual)
    public function fechaLarga(): string
    {
        return $this->fechaCarbon()?->translatedFormat('d \d\e F \d\e Y') ?? '';
    }
}
