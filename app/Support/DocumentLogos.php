<?php

namespace App\Support;

use App\Models\Company;

/**
 * The logos in the header of the documents: ours and, when it has one, the
 * one of the company. They go inside the HTML, because DomPDF cannot read the
 * private disk, and with their size, because it does not scale them alone.
 *
 * @phpstan-type Logo array{src: string, width: float, height: float, alt: string}
 */
final class DocumentLogos
{
    /** Longest side of the image, in pixels: enough to print it. */
    private const MAX_PIXELS = 400;

    /**
     * @param  float  $width  Space for the logo, in points.
     * @param  float  $height  Space for the logo, in points.
     * @return Logo|null
     */
    public static function segsa(float $width, float $height): ?array
    {
        $path = public_path('images/logo.jpeg');

        return is_file($path) ? self::logo((string) file_get_contents($path), 'SEGSA', $width, $height) : null;
    }

    /**
     * The logo of the company, or null without one. A missing or damaged file
     * is left out: it must not stop a medical document.
     *
     * @return Logo|null
     */
    public static function company(?Company $company, float $width, float $height): ?array
    {
        $filepath = $company?->logo['filepath'] ?? null;
        $content = $filepath ? storage()->get($filepath) : null;

        return $content ? self::logo($content, $company->name, $width, $height) : null;
    }

    /**
     * @return Logo|null
     */
    private static function logo(string $content, string $alt, float $width, float $height): ?array
    {
        $size = @getimagesizefromstring($content);
        $jpeg = $size ? self::jpeg($content, $size) : null;

        if ($jpeg === null) {
            return null;
        }

        $scale = min($width / $size[0], $height / $size[1]);

        return [
            'src' => 'data:image/jpeg;base64,'.base64_encode($jpeg),
            'width' => round($size[0] * $scale, 1),
            'height' => round($size[1] * $scale, 1),
            'alt' => $alt,
        ];
    }

    /**
     * The image as a small JPEG on white, whatever its format, so that a large
     * logo does not make every document heavy.
     *
     * @param  array{0: int, 1: int}  $size
     */
    private static function jpeg(string $content, array $size): ?string
    {
        $image = @imagecreatefromstring($content);

        if ($image === false) {
            return null;
        }

        $scale = min(1, self::MAX_PIXELS / max($size[0], $size[1]));
        $width = max(1, (int) round($size[0] * $scale));
        $height = max(1, (int) round($size[1] * $scale));
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        ob_start();
        imagejpeg($canvas, null, 90);

        return (string) ob_get_clean();
    }
}
