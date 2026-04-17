<?php

namespace App\Support;

/**
 * يحوّل النص العربي إلى أشكال عرض (glyph joining) مناسبة لـ DomPDF الذي لا يدعم ربط الحروف.
 */
final class ArabicPdfText
{
    /**
     * @param  bool  $hinduDigits  إن true تحوّل الأرقام 0-9 إلى أرقام هندية (قد يؤثر على تواريخ/أرقام إنجليزية داخل النص)
     */
    public static function shape(?string $text, bool $hinduDigits = false): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        if (! self::containsArabic($text)) {
            return $text;
        }

        require_once __DIR__.'/I18N_Arabic_Glyphs.php';

        $glyphs = new \I18N_Arabic_Glyphs();

        // عرض عريض يقلّل تقسيم الكلمات داخل utf8Glyphs
        return $glyphs->utf8Glyphs($text, 5000, $hinduDigits);
    }

    private static function containsArabic(string $text): bool
    {
        return (bool) preg_match('/[\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{08A0}-\x{08FF}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}]/u', $text);
    }
}
