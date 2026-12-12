<?php

namespace App\Enums;

use App\Enums\Concerns\StageFlow;
use App\Enums\Concerns\StepFlow;

/**
 * Life cycle of a document the company keeps current ("document" boards).
 */
enum DocumentStage: string implements StepFlow
{
    use StageFlow;

    case DRAFT = 'draft';
    case REVIEW = 'review';
    case APPROVED = 'approved';
    case CURRENT = 'current';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Borrador',
            self::REVIEW => 'En revisión',
            self::APPROVED => 'Aprobado',
            self::CURRENT => 'Vigente',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::DRAFT => 'Borradores',
            self::REVIEW => 'En revisión',
            self::APPROVED => 'Aprobados',
            self::CURRENT => 'Vigentes',
        };
    }

    /**
     * Text of the button that moves the document to this stage.
     */
    public function actionLabel(): string
    {
        return match ($this) {
            self::DRAFT => 'Volver a borrador',
            self::REVIEW => 'Enviar a revisión',
            self::APPROVED => 'Aprobar',
            self::CURRENT => 'Publicar como vigente',
        };
    }

    /**
     * Whether the document needs every minimum content to be in this stage.
     */
    public function needsAllContents(): bool
    {
        return in_array($this, [self::APPROVED, self::CURRENT], true);
    }
}
