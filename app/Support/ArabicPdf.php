<?php
// =======================================
// اسم الملف: ArabicPdf.php
// الوصف: أدوات مساندة — ArabicPdf
// =======================================



namespace App\Support;

use Barryvdh\DomPDF\PDF as PdfWrapper;

/**
 * DomPDF settings for correct UTF-8 Arabic rendering with DejaVu Sans.
 */
final class ArabicPdf
{
    /**
     * Apply after Pdf::loadView(...). Improves RTL / Arabic glyph output.
     */
    public static function configure(PdfWrapper $pdf): void
    {
        $dompdf = $pdf->getDomPDF();

        // Registered family name in DomPDF (see vendor/dompdf/dompdf/lib/fonts)
        $dompdf->set_option('defaultFont', 'DejaVu Sans');
        $dompdf->set_option('isHtml5ParserEnabled', true);
        // Subsetting can drop Arabic glyphs in some builds; embed full font metrics
        $dompdf->set_option('isFontSubsettingEnabled', false);
        $dompdf->set_option('isRemoteEnabled', true);
        $dompdf->set_option('defaultMediaType', 'screen');
    }
}
