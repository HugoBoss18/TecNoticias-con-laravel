<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Filtra el HTML de TinyMCE antes de mostrarlo.
 * Conserva párrafos, tablas, listas, enlaces y estilos inline (color, fuente,
 * alineación...) y elimina <script>, <iframe>, eventos on* y enlaces javascript:.
 */
class LimpiadorHtml
{
    private static ?HTMLPurifier $purifier = null;

    public static function limpiar(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return self::purifier()->purify($html);
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier === null) {
            $cache = storage_path('app/purifier');
            if (! is_dir($cache)) {
                mkdir($cache, 0755, true);
            }

            $config = HTMLPurifier_Config::createDefault();
            $config->set('Core.Encoding', 'UTF-8');
            // Transitional conserva atributos viejos que usan las noticias (align, valign, bgcolor, nowrap)
            $config->set('HTML.Doctype', 'XHTML 1.0 Transitional');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('Cache.SerializerPath', $cache);

            self::$purifier = new HTMLPurifier($config);
        }

        return self::$purifier;
    }
}
