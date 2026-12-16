<?php

namespace App\Enums;

/**
 * Hierarchy of controls, from the most to the least effective.
 */
enum ControlType: string
{
    case ELIMINATION = 'elimination';
    case SUBSTITUTION = 'substitution';
    case ENGINEERING = 'engineering';
    case ADMINISTRATIVE = 'administrative';
    case PPE = 'ppe';

    public function label(): string
    {
        return match ($this) {
            ControlType::ELIMINATION => 'Eliminación',
            ControlType::SUBSTITUTION => 'Sustitución',
            ControlType::ENGINEERING => 'Controles de ingeniería',
            ControlType::ADMINISTRATIVE => 'Controles administrativos',
            ControlType::PPE => 'EPP',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (ControlType $type) => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
