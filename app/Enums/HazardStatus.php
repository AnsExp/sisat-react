<?php

namespace App\Enums;

/**
 * Progress of the controls of a hazard.
 */
enum HazardStatus: string
{
    case PENDING = 'pending';
    case IN_PROGRESS = 'in_progress';
    case CONTROLLED = 'controlled';

    public function label(): string
    {
        return match ($this) {
            HazardStatus::PENDING => 'Pendiente',
            HazardStatus::IN_PROGRESS => 'En curso',
            HazardStatus::CONTROLLED => 'Controlado',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (HazardStatus $status) => ['value' => $status->value, 'label' => $status->label()], self::cases());
    }
}
