<?php

namespace App\Enums;

/**
 * Types of hazard of the risk matrix, the same groups the FEMO uses for the
 * risks of the position.
 */
enum HazardType: string
{
    case PHYSICAL = 'physical';
    case MECHANICAL = 'mechanical';
    case CHEMICAL = 'chemical';
    case BIOLOGICAL = 'biological';
    case ERGONOMIC = 'ergonomic';
    case PSYCHOSOCIAL = 'psychosocial';

    public function label(): string
    {
        return match ($this) {
            HazardType::PHYSICAL => 'Físico',
            HazardType::MECHANICAL => 'Mecánico',
            HazardType::CHEMICAL => 'Químico',
            HazardType::BIOLOGICAL => 'Biológico',
            HazardType::ERGONOMIC => 'Ergonómico',
            HazardType::PSYCHOSOCIAL => 'Psicosocial',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (HazardType $type) => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
