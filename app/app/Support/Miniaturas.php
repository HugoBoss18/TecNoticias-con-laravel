<?php

namespace App\Support;

use RuntimeException;

/**
 * Genera las dos miniaturas legacy con los mismos tamaños que el sistema actual:
 *  - thumbnails/          : 150 px por el lado mayor
 *  - thumbnails_190x80/   : 190 px de ancho si es horizontal, 80 px de alto si es vertical
 */
class Miniaturas
{
    private const MAX_MEGAPIXELES = 40_000_000; // Evita agotar la memoria con imágenes enormes

    public static function generar(string $origen, string $ext, string $destino150, string $destino190): void
    {
        $info = @getimagesize($origen);
        if (! $info) {
            throw new RuntimeException('El archivo no es una imagen válida.');
        }

        [$ancho, $alto] = $info;

        if ($ancho * $alto > self::MAX_MEGAPIXELES) {
            throw new RuntimeException('La imagen es demasiado grande (máximo 40 megapíxeles).');
        }

        $imagen = match ($ext) {
            'jpg'   => @imagecreatefromjpeg($origen),
            'png'   => @imagecreatefrompng($origen),
            'gif'   => @imagecreatefromgif($origen),
            'webp'  => @imagecreatefromwebp($origen),
            default => false,
        };

        if (! $imagen) {
            throw new RuntimeException('No se pudo leer la imagen.');
        }

        // Miniatura 1: lado mayor de 150 px
        [$w1, $h1] = $ancho > $alto
            ? [150, max(1, (int) round(150 * $alto / $ancho))]
            : [max(1, (int) round(150 * $ancho / $alto)), 150];

        // Miniatura 2: 190 de ancho (horizontal) u 80 de alto (vertical)
        [$w2, $h2] = $ancho > $alto
            ? [190, max(1, (int) round(190 * $alto / $ancho))]
            : [max(1, (int) round(80 * $ancho / $alto)), 80];

        self::guardar($imagen, $ancho, $alto, $w1, $h1, $ext, $destino150);
        self::guardar($imagen, $ancho, $alto, $w2, $h2, $ext, $destino190);
    }

    private static function guardar($imagen, int $anchoOrig, int $altoOrig, int $w, int $h, string $ext, string $destino): void
    {
        $carpeta = dirname($destino);
        if (! is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $miniatura = imagecreatetruecolor($w, $h);

        // Conserva la transparencia de PNG, GIF y WEBP
        if ($ext === 'png' || $ext === 'gif' || $ext === 'webp') {
            imagealphablending($miniatura, false);
            imagesavealpha($miniatura, true);
            $transparente = imagecolorallocatealpha($miniatura, 0, 0, 0, 127);
            imagefilledrectangle($miniatura, 0, 0, $w, $h, $transparente);
        }

        imagecopyresampled($miniatura, $imagen, 0, 0, 0, 0, $w, $h, $anchoOrig, $altoOrig);

        $ok = match ($ext) {
            'jpg' => imagejpeg($miniatura, $destino, 80),
            'png' => imagepng($miniatura, $destino, 8),
            'gif'  => imagegif($miniatura, $destino),
            'webp' => imagewebp($miniatura, $destino, 85),
        };

        if (! $ok) {
            throw new RuntimeException('No se pudo guardar la miniatura.');
        }
    }
}
