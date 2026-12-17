<?php

namespace App\Enums;

enum Month: string
{
    case JANUARY = 'january';
    case FEBRUARY = 'february';
    case MARCH = 'march';
    case APRIL = 'april';
    case MAY = 'may';
    case JUNE = 'june';
    case JULY = 'july';
    case AUGUST = 'august';
    case SEPTEMBER = 'september';
    case OCTOBER = 'october';
    case NOVEMBER = 'november';
    case DECEMBER = 'december';

    public function label(): string
    {
        return match ($this) {
            self::JANUARY => 'Enero',
            self::FEBRUARY => 'Febrero',
            self::MARCH => 'Marzo',
            self::APRIL => 'Abril',
            self::MAY => 'Mayo',
            self::JUNE => 'Junio',
            self::JULY => 'Julio',
            self::AUGUST => 'Agosto',
            self::SEPTEMBER => 'Septiembre',
            self::OCTOBER => 'Octubre',
            self::NOVEMBER => 'Noviembre',
            self::DECEMBER => 'Diciembre',
        };
    }

    /**
     * The month of a number from 1 to 12.
     */
    public static function fromNumber(int $number): self
    {
        return self::cases()[$number - 1];
    }

    public function number(): int
    {
        return match ($this) {
            self::JANUARY => 1,
            self::FEBRUARY => 2,
            self::MARCH => 3,
            self::APRIL => 4,
            self::MAY => 5,
            self::JUNE => 6,
            self::JULY => 7,
            self::AUGUST => 8,
            self::SEPTEMBER => 9,
            self::OCTOBER => 10,
            self::NOVEMBER => 11,
            self::DECEMBER => 12,
        };
    }
}
