<?php

namespace App\Http\Sisat;

use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Models\SisatModule;

/**
 * Data of the "guidance-planning" module page.
 *
 * Example only: it returns static data and does not query the database yet.
 */
class GuidancePlanning implements ModuleData
{
    /**
     * @return array{
     *     summary: array{progress: float, completed: int, total: int, nextReview: string},
     *     indicators: list<array{label: string, value: string, hint: string}>,
     *     activities: list<array{slug: string, name: string, responsable: string, progress: int, status: string}>,
     *     milestones: list<array{date: string, title: string, done: bool}>,
     * }
     */
    public function data(Company $company, SisatModule $module): array
    {
        return [
            'company' => CompanyResource::make($company)->resolve(),
            'module' => $module->only(['id', 'name', 'slug']),
            'summary' => [
                'progress' => 58.3,
                'completed' => 2,
                'total' => 6,
                'nextReview' => '2027-01-15',
            ],
            'indicators' => [
                ['label' => 'Procesos mapeados', 'value' => '12 / 15', 'hint' => 'Procesos con riesgos identificados'],
                ['label' => 'Diagnósticos realizados', 'value' => '3', 'hint' => 'General, físico y mental'],
                ['label' => 'Riesgos priorizados', 'value' => '27', 'hint' => 'En la matriz de riesgos'],
                ['label' => 'Acciones planificadas', 'value' => '18', 'hint' => 'En el plan de gestión'],
            ],
            'activities' => [
                ['slug' => 'process-mapping', 'name' => 'Mapeo de procesos', 'responsable' => 'Monitor de seguridad', 'progress' => 100, 'status' => 'completed'],
                ['slug' => 'general-diagnosis', 'name' => 'Diagnóstico general', 'responsable' => 'Profesional de la salud', 'progress' => 100, 'status' => 'completed'],
                ['slug' => 'physical-diagnosis', 'name' => 'Diagnóstico físico', 'responsable' => 'Profesional de la salud', 'progress' => 75, 'status' => 'in_progress'],
                ['slug' => 'mental-diagnosis', 'name' => 'Diagnóstico mental', 'responsable' => 'Profesional de la salud', 'progress' => 40, 'status' => 'in_progress'],
                ['slug' => 'data-review', 'name' => 'Revisión de datos', 'responsable' => 'Monitor de seguridad', 'progress' => 35, 'status' => 'in_progress'],
                ['slug' => 'management-planning', 'name' => 'Planificación de la gestión', 'responsable' => 'Monitor de seguridad', 'progress' => 0, 'status' => 'pending'],
            ],
            'milestones' => [
                ['date' => '2026-10-01', 'title' => 'Inicio del diagnóstico', 'done' => true],
                ['date' => '2026-11-20', 'title' => 'Mapa de procesos aprobado', 'done' => true],
                ['date' => '2026-12-20', 'title' => 'Cierre de diagnósticos', 'done' => false],
                ['date' => '2027-01-15', 'title' => 'Plan de gestión aprobado', 'done' => false],
            ],
        ];
    }
}
