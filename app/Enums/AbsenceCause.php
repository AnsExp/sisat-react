<?php

namespace App\Enums;

enum AbsenceCause: string
{
    case COMMON_ILLNESS = 'common_illness';
    case WORK_ACCIDENT = 'work_accident';
    case OCCUPATIONAL_DISEASE = 'occupational_disease';
    case MATERNITY_PATERNITY = 'maternity_paternity';
    case PERSONAL_LEAVE = 'personal_leave';
    case DOMESTIC_CALAMITY = 'domestic_calamity';
    case UNJUSTIFIED = 'unjustified';

    public function label(): string
    {
        return match ($this) {
            AbsenceCause::COMMON_ILLNESS => 'Enfermedad común',
            AbsenceCause::WORK_ACCIDENT => 'Accidente de trabajo',
            AbsenceCause::OCCUPATIONAL_DISEASE => 'Enfermedad profesional',
            AbsenceCause::MATERNITY_PATERNITY => 'Maternidad o paternidad',
            AbsenceCause::PERSONAL_LEAVE => 'Permiso personal',
            AbsenceCause::DOMESTIC_CALAMITY => 'Calamidad doméstica',
            AbsenceCause::UNJUSTIFIED => 'Injustificada',
        };
    }

    /**
     * Whether the days count as absenteeism by medical cause (SISAT
     * indicator 79). Maternity and paternity leaves are not illnesses.
     */
    public function isMedical(): bool
    {
        return in_array($this, [
            AbsenceCause::COMMON_ILLNESS,
            AbsenceCause::WORK_ACCIDENT,
            AbsenceCause::OCCUPATIONAL_DISEASE,
        ], true);
    }

    /**
     * The causes for a select, in the order of the enum.
     *
     * @return list<array{value: string, label: string, is_medical: bool}>
     */
    public static function options(): array
    {
        return array_map(fn (AbsenceCause $cause) => [
            'value' => $cause->value,
            'label' => $cause->label(),
            'is_medical' => $cause->isMedical(),
        ], self::cases());
    }
}
