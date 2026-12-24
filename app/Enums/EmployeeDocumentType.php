<?php

namespace App\Enums;

use App\Models\Absence;
use App\Models\User;

/**
 * Types of the documents uploaded from the page of the employee. The value is
 * the key of the document.
 */
enum EmployeeDocumentType: string
{
    /** Made by another provider: it does not count as an evaluation of ours. */
    case EXTERNAL_FEMO = 'external_femo';
    case ABSENCE_EVIDENCE = Absence::DOCUMENT_KEY;
    case MEDICAL_EXAM = 'medical_exam';
    case OTHER_MEDICAL = 'other_medical';
    case TRAINING_CERTIFICATE = 'training_certificate';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::EXTERNAL_FEMO => 'FEMO externa',
            self::ABSENCE_EVIDENCE => 'Evidencia de ausentismo',
            self::MEDICAL_EXAM => 'Examen médico o de laboratorio',
            self::OTHER_MEDICAL => 'Otro documento médico',
            self::TRAINING_CERTIFICATE => 'Certificado de capacitación',
            self::OTHER => 'Otro documento (no médico)',
        };
    }

    /**
     * Whether it has health data, so opening it needs read.medical-documents.
     */
    public function isMedical(): bool
    {
        return ! in_array($this, [self::TRAINING_CERTIFICATE, self::OTHER], true);
    }

    /**
     * Whether the user can upload it. The evidence of an absence follows the
     * permission of the absences, whose form already takes documents.
     */
    public function canBeUploadedBy(User $user): bool
    {
        return match (true) {
            $this === self::ABSENCE_EVIDENCE => $user->can('store.absences'),
            $this->isMedical() => $user->can('read.medical-documents'),
            default => true,
        };
    }

    /**
     * The types the user can upload, in the order of the enum.
     *
     * @return list<self>
     */
    public static function uploadableBy(User $user): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => $type->canBeUploadedBy($user)));
    }

    /**
     * The types the user can upload, for a select.
     *
     * @return list<array{value: string, label: string, is_medical: bool}>
     */
    public static function options(User $user): array
    {
        return array_map(fn (self $type) => [
            'value' => $type->value,
            'label' => $type->label(),
            'is_medical' => $type->isMedical(),
        ], self::uploadableBy($user));
    }

    /**
     * @return list<string>
     */
    public static function medicalKeys(): array
    {
        return array_values(array_map(
            fn (self $type) => $type->value,
            array_filter(self::cases(), fn (self $type) => $type->isMedical()),
        ));
    }
}
