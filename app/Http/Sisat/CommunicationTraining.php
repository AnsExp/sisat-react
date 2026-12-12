<?php

namespace App\Http\Sisat;

use App\Http\Services\SisatProgressService;
use App\Models\Company;
use App\Models\SisatModule;
use Inertia\Inertia;

/**
 * Data of the "communication-training" module page: the progress of the
 * module and of its activities that apply to the company.
 */
class CommunicationTraining implements ModuleData
{
    public function __construct(private SisatProgressService $progress) {}

    public function data(Company $company, SisatModule $module): array
    {
        return [
            'compliance' => Inertia::defer(fn () => $this->progress->module($company, $module)),
        ];
    }
}
