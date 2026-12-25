<?php

namespace App\Http\Sisat;

use App\Http\Services\SisatProgressService;
use App\Models\Company;
use App\Models\SisatModule;
use Inertia\Inertia;

/**
 * Data of a module summary page: the progress of the module and of its
 * activities that apply to the company. Each module extends it in
 * App\Http\Sisat\{Module}.
 */
abstract class ModuleComplianceData implements ModuleData
{
    public function __construct(private SisatProgressService $progress) {}

    public function data(Company $company, SisatModule $module): array
    {
        return [
            'compliance' => Inertia::defer(fn () => $this->progress->module($company, $module, request()->user())),
        ];
    }
}
