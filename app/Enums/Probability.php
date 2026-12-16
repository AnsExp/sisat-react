<?php

namespace App\Enums;

/**
 * Probability that the damage happens, in the general method of the INSHT.
 */
enum Probability: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';

    public function label(): string
    {
        return match ($this) {
            Probability::LOW => 'Baja',
            Probability::MEDIUM => 'Media',
            Probability::HIGH => 'Alta',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (Probability $probability) => ['value' => $probability->value, 'label' => $probability->label()], self::cases());
    }
}
