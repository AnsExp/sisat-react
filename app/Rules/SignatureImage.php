<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A handwritten signature drawn on the signature pad, sent as a JPEG data
 * URL ("data:image/jpeg;base64,…"). JPEG, not PNG, because DomPDF embeds it
 * as is, while a PNG with transparency needs the GD extension.
 *
 * The signature is only stamped on the document being generated: it is
 * never stored in the database nor kept for reuse.
 */
class SignatureImage implements ValidationRule
{
    public const PREFIX = 'data:image/jpeg;base64,';

    /** Largest decoded image, in bytes. */
    private const MAX_BYTES = 300 * 1024;

    /** Largest side, in pixels. */
    private const MAX_SIDE = 3000;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $image = is_string($value) && str_starts_with($value, self::PREFIX)
            ? base64_decode(substr($value, strlen(self::PREFIX)), true)
            : false;

        if ($image === false || $image === '') {
            $fail('La firma no es válida. Vuelve a firmar.');

            return;
        }

        if (strlen($image) > self::MAX_BYTES) {
            $fail('La firma es demasiado grande. Vuelve a firmar.');

            return;
        }

        $size = @getimagesizefromstring($image);

        if ($size === false || $size[2] !== IMAGETYPE_JPEG || $size[0] > self::MAX_SIDE || $size[1] > self::MAX_SIDE) {
            $fail('La firma no es válida. Vuelve a firmar.');
        }
    }
}
