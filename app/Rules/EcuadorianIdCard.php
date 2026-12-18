<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * An Ecuadorian ID card (cédula) that is well formed, even if no one holds
 * it: ten digits, a province code (01–24, or 30 for Ecuadorians abroad), a
 * third digit below 6 and the module 10 check digit of the Civil Registry.
 *
 * In the local environment every value passes, so fake data can be typed.
 * TODO: remove the local bypass before production (see diary/AGENDA.md).
 */
class EcuadorianIdCard implements ValidationRule
{
    /**
     * Weights of the first nine digits in the check digit.
     */
    private const WEIGHTS = [2, 1, 2, 1, 2, 1, 2, 1, 2];

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (app()->isLocal()) {
            return;
        }

        if (! is_string($value) || ! self::isValid($value)) {
            $fail('La cédula no es válida.');
        }
    }

    /**
     * Whether the number is a well-formed Ecuadorian ID card.
     */
    public static function isValid(string $number): bool
    {
        if (preg_match('/^\d{10}$/', $number) !== 1) {
            return false;
        }

        $digits = array_map('intval', str_split($number));
        $province = $digits[0] * 10 + $digits[1];

        if (($province < 1 || $province > 24) && $province !== 30) {
            return false;
        }

        if ($digits[2] >= 6) {
            return false;
        }

        $sum = 0;

        foreach (self::WEIGHTS as $index => $weight) {
            $product = $digits[$index] * $weight;
            $sum += $product > 9 ? $product - 9 : $product;
        }

        return (10 - $sum % 10) % 10 === $digits[9];
    }
}
