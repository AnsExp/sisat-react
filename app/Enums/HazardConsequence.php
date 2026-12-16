<?php

namespace App\Enums;

/**
 * Severity of the damage, in the general method of the INSHT.
 */
enum HazardConsequence: string
{
    case SLIGHTLY_HARMFUL = 'slightly_harmful';
    case HARMFUL = 'harmful';
    case EXTREMELY_HARMFUL = 'extremely_harmful';

    public function label(): string
    {
        return match ($this) {
            HazardConsequence::SLIGHTLY_HARMFUL => 'Ligeramente dañino',
            HazardConsequence::HARMFUL => 'Dañino',
            HazardConsequence::EXTREMELY_HARMFUL => 'Extremadamente dañino',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (HazardConsequence $consequence) => ['value' => $consequence->value, 'label' => $consequence->label()], self::cases());
    }
}
