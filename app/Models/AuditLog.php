<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $user_id null when the user was deleted
 * @property int|null $company_id null for records of no company
 * @property string $table
 * @property int $record_id
 * @property string $action one of AuditTrail::ACTIONS
 * @property string|null $ip_address
 * @property string|null $agent
 * @property array<string, mixed>|null $old_data null on create
 * @property array<string, mixed>|null $new_data null on delete
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id', 'company_id', 'table', 'record_id', 'action',
    'ip_address', 'agent', 'old_data', 'new_data',
])]
class AuditLog extends Model
{
    /** Spanish names of the audited tables, for the log view. */
    public const TABLES = [
        'absences' => 'Ausencias',
        'ciius' => 'CIIU',
        'ciuos' => 'CIUO',
        'companies' => 'Empresas',
        'company_metadata' => 'Datos de la empresa',
        'doctors' => 'Médicos',
        'dispensary_cares' => 'Atenciones médicas',
        'documents' => 'Documentos',
        'employees' => 'Empleados',
        'employee_vulnerabilities' => 'Vulnerabilidades del empleado',
        'hazards' => 'Peligros',
        'holidays' => 'Días festivos',
        'medical_kits' => 'Botiquín',
        'medical_kit_movements' => 'Movimientos del botiquín',
        'positions' => 'Puestos',
        'risk_matrices' => 'Matrices de riesgo',
        'sisat_activities' => 'Actividades SISAT',
        'sisat_modules' => 'Módulos SISAT',
        'sisat_results' => 'Resultados SISAT',
        'trainings' => 'Capacitaciones',
        'users' => 'Usuarios',
        'vital_signs' => 'Signos vitales',
        'vulnerability_groups' => 'Grupos vulnerables',
        'workspaces' => 'Áreas de trabajo',
    ];

    /** Spanish names of the actions. */
    public const ACTIONS = [
        'created' => 'Creación',
        'updated' => 'Modificación',
        'deleted' => 'Eliminación',
        'restored' => 'Restauración',
    ];

    protected function casts()
    {
        return [
            'new_data' => 'array',
            'old_data' => 'array',
            'record_id' => 'integer',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
