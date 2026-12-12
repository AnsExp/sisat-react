<?php

namespace App\Enums;

/**
 * Hierarchy of controls, from the most to the least effective.
 */
enum ControlHierarchy: string
{
    case ELIMINATION = 'elimination';
    case SUBSTITUTION = 'substitution';
    case ENGINEERING = 'engineering';
    case ADMINISTRATIVE = 'administrative';
    case PPE = 'ppe';

    public function label(): string
    {
        return match ($this) {
            self::ELIMINATION => 'Eliminación',
            self::SUBSTITUTION => 'Sustitución',
            self::ENGINEERING => 'Ingeniería',
            self::ADMINISTRATIVE => 'Administrativo',
            self::PPE => 'EPP',
        };
    }

    /**
     * Position in the hierarchy, 1 for the most effective.
     */
    public function rank(): int
    {
        return array_search($this, self::cases(), true) + 1;
    }

    /**
     * The upper levels act on the hazard itself, not on the worker.
     */
    public function isUpper(): bool
    {
        return in_array($this, [self::ELIMINATION, self::SUBSTITUTION, self::ENGINEERING], true);
    }
}
