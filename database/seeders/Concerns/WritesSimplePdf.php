<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Str;

/**
 * Builds small PDF files by hand, so the seeders can attach documents that
 * open in the browser without the cost of rendering a view with DomPDF.
 */
trait WritesSimplePdf
{
    /**
     * A one-page PDF with a title and some lines of text.
     *
     * @param  list<string>  $lines
     */
    private function pdf(string $title, array $lines): string
    {
        $escape = fn (string $text) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], mb_convert_encoding($text, 'Windows-1252', 'UTF-8'));
        $stream = 'BT /F1 15 Tf 56 780 Td ('.$escape(Str::limit($title, 70)).') Tj ET BT /F1 10 Tf 14 TL 56 750 Td';

        foreach ($lines as $line) {
            $stream .= ' ('.$escape(Str::limit($line, 100)).") ' ";
        }

        $stream .= ' ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
