<?php

namespace App\Enums;

/**
 * Why an accident case was closed before its corrective actions were closed
 * (literal 5.a). Reaching the last stage closes the case without a reason.
 */
enum AccidentClosureReason: string
{
    case NOT_APPLICABLE = 'not_applicable';
    case IESS_QUALIFIED = 'iess_qualified';
    case ERRONEOUS = 'erroneous';

    public function label(): string
    {
        return match ($this) {
            self::NOT_APPLICABLE => 'No aplica',
            self::IESS_QUALIFIED => 'Calificado por el IESS',
            self::ERRONEOUS => 'Registro erróneo',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::NOT_APPLICABLE => 'Incidente sin lesión o suceso no laboral: no se notifica ni se investiga.',
            self::IESS_QUALIFIED => 'El IESS resolvió el caso. Requiere el aviso presentado.',
            self::ERRONEOUS => 'Se registró por error. Queda anulado, no se borra, y no cuenta en los indicadores.',
        };
    }

    /**
     * Whether the case still has to be notified to the IESS.
     */
    public function keepsNotice(): bool
    {
        return $this === self::IESS_QUALIFIED;
    }

    /**
     * Whether the case counts in the indicators and the dashboard.
     */
    public function counts(): bool
    {
        return $this !== self::ERRONEOUS;
    }
}
