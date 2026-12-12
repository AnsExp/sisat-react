<?php

namespace App\Enums;

use App\Enums\Concerns\CaseFlow;
use App\Enums\Concerns\StageFlow;

/**
 * Etapas de un accidente o incidente de trabajo (literal 5.a).
 *
 * Flujo: registrado → aviso a seguridad social → investigado → acciones cerradas.
 */
enum AccidentInvestigationProcedureStep: string implements CaseFlow
{
    use StageFlow;

    case REGISTERED = 'registered';
    case SOCIAL_SECURITY = 'social_security';
    case INVESTIGATED = 'investigated';
    case CLOSED_ACTIONS = 'closed_actions';

    public function label(): string
    {
        return match ($this) {
            self::REGISTERED => 'Registrado',
            self::SOCIAL_SECURITY => 'Aviso a seguridad social',
            self::INVESTIGATED => 'Investigado',
            self::CLOSED_ACTIONS => 'Acciones cerradas',
        };
    }

    /**
     * Nombre en plural para los conteos («3 registrados»).
     */
    public function pluralLabel(): string
    {
        return match ($this) {
            self::REGISTERED => 'Registrados',
            self::SOCIAL_SECURITY => 'Con aviso',
            self::INVESTIGATED => 'Investigados',
            self::CLOSED_ACTIONS => 'Con acciones cerradas',
        };
    }

    /**
     * Texto de ayuda para el detalle que se escribe al llegar a esta etapa.
     */
    public function detailHint(): string
    {
        return match ($this) {
            self::REGISTERED => 'Descripción del suceso',
            self::SOCIAL_SECURITY => 'Número del aviso presentado; si es un incidente, indica que no aplica',
            self::INVESTIGATED => 'Causas inmediatas y básicas, y acciones correctivas definidas',
            self::CLOSED_ACTIONS => 'Acciones correctivas cerradas y verificación de su eficacia',
        };
    }
}
