<?php

namespace App\Http\Controllers;

use App\Enums\RiskLevel;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'company' => ['nullable', 'integer', 'exists:companies,id'],
        ]);

        $companies = Company::orderBy('name')->get();
        $selectedCompany = $companies->firstWhere('id', $validated['company'] ?? null) ?? $companies->first();

        return Inertia::render('dashboard', [
            'companies' => CompanyResource::collection($companies)->resolve(),
            'selectedCompanyId' => $selectedCompany?->id,
            'kpis' => $this->kpis(),
            'moduleCompliance' => $this->moduleCompliance(),
            'incidents' => $this->incidents(),
            'riskLevels' => $this->riskLevels(),
            'exams' => $this->exams(),
        ]);
    }

    /**
     * Random KPI cards until real company metrics are available.
     *
     * @return list<array{key: string, title: string, value: string, hint: string}>
     */
    private function kpis(): array
    {
        $totalActivities = 43;
        $completedActivities = random_int(10, $totalActivities);
        $yearIncidents = random_int(0, 20);

        return [
            ['key' => 'employees', 'title' => 'Empleados', 'value' => (string) random_int(20, 500), 'hint' => '+'.random_int(0, 20).' este mes'],
            ['key' => 'compliance', 'title' => 'Cumplimiento SISAT', 'value' => random_int(30, 100).'%', 'hint' => sprintf('%+d%% vs. mes anterior', random_int(-10, 10))],
            ['key' => 'activities', 'title' => 'Actividades completadas', 'value' => "{$completedActivities} / {$totalActivities}", 'hint' => ($totalActivities - $completedActivities).' pendientes'],
            ['key' => 'incidents', 'title' => 'Incidentes del año', 'value' => (string) $yearIncidents, 'hint' => random_int(0, min(5, $yearIncidents)).' en el último mes'],
        ];
    }

    /**
     * Random SISAT compliance percentage per module.
     *
     * @return list<array{module: string, completed: int}>
     */
    private function moduleCompliance(): array
    {
        return collect(['Gestión', 'Técnica', 'Talento humano', 'Procedimientos', 'Salud', 'Emergencias'])
            ->map(fn (string $module): array => ['module' => $module, 'completed' => random_int(20, 100)])
            ->all();
    }

    /**
     * Random accidents and near misses for the last six months.
     *
     * @return list<array{month: string, incidents: int, nearMisses: int}>
     */
    private function incidents(): array
    {
        return collect(['Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'])
            ->map(fn (string $month): array => ['month' => $month, 'incidents' => random_int(0, 5), 'nearMisses' => random_int(2, 10)])
            ->all();
    }

    /**
     * Random employee count per risk level.
     *
     * @return list<array{level: string, employees: int}>
     */
    private function riskLevels(): array
    {
        return collect(RiskLevel::cases())
            ->map(fn (RiskLevel $level): array => ['level' => $level->value, 'employees' => random_int(5, 150)])
            ->all();
    }

    /**
     * Random occupational exams done vs. pending per type.
     *
     * @return list<array{type: string, done: int, pending: int}>
     */
    private function exams(): array
    {
        return collect(['Pre-ocupacional', 'Periódico', 'Reintegro', 'Retiro'])
            ->map(fn (string $type): array => ['type' => $type, 'done' => random_int(0, 150), 'pending' => random_int(0, 30)])
            ->all();
    }
}
