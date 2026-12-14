<?php

namespace App\Enums;

enum ManagementPlanningType: string
{
    case NEW_ACTIVITY = 'new_activity';
    case NEW_MACHINE = 'new_machine';
    case NEW_WORK_METHOD = 'new_work_method';
    case NEW_SERVICE = 'new_service';
    case ADDITION_OF_PERSONAL = 'addition_of_personnel';
    case NEW_SUBSTANCE = 'new_substance';

    public function label(): string
    {
        return match ($this) {
            self::NEW_ACTIVITY => 'Inicio de nuevas actividades o proyecto',
            self::NEW_MACHINE => 'Nueva máquina',
            self::NEW_WORK_METHOD => 'Nuevo método de trabajo',
            self::NEW_SERVICE => 'Nuevo servicio',
            self::ADDITION_OF_PERSONAL => 'Incorporación de personal',
            self::NEW_SUBSTANCE => 'Nuevas sustancias químicas o agentes biológicos',
        };
    }
}
