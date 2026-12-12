<?php

namespace App\Http\Sisat;

use App\Http\Resources\DocumentResource;
use App\Http\Resources\EmployeeResource;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;

/**
 * Props of a diagnosis activity: the employees of the company, filtered by
 * whether their diagnosis is current, and the documents of one of them. Each
 * activity extends it in App\Http\Sisat\{Module}\{Activity}.
 */
abstract class DiagnosisData implements ActivityData
{
    /**
     * Key of the documents of the diagnosis.
     */
    abstract protected function key(): string;

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            'data' => Inertia::defer(function () use ($company) {
                $filter = request('filter');
                $employees = $company->employees()
                    ->when($filter === 'diagnosed', fn (Builder $query) => $query->whereHas('documents', $this->currentDiagnosis(...)))
                    ->when($filter === 'undiagnosed', fn (Builder $query) => $query->whereDoesntHave('documents', $this->currentDiagnosis(...)))
                    ->with(['workspace', 'position'])
                    ->orderBy('first_name')
                    ->orderBy('id')
                    ->paginate(config('app.page_limit'));

                return EmployeeResource::collection($employees);
            }),
            'documents' => Inertia::optional(function () use ($company) {
                $employee = $company->employees()->find(request('employeeId'));
                if (! $employee) {
                    return [];
                }

                return DocumentResource::collection($employee->documents()->where('key', $this->key())->latest()->latest('id')->get())->resolve();
            }),
        ];
    }

    /**
     * A diagnosis is current when it was uploaded a year ago or less.
     */
    private function currentDiagnosis(Builder $query): void
    {
        $query->where('key', $this->key())
            ->where('created_at', '>=', now()->subYear());
    }
}
