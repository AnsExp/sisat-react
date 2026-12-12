<?php

namespace App\Http\Sisat;

use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Inertia\Inertia;

/**
 * Props of a register of cases that were identified in another activity: a
 * "cases" board plus how many cases that activity has, to reconcile both.
 */
abstract class RegisteredCasesData extends CaseBoardData
{
    /**
     * Slug of the activity where the cases are identified.
     */
    abstract protected function sourceActivity(): string;

    /**
     * Whether a case of that activity has to be registered here.
     */
    protected function mustBeRegistered(SisatResult $case): bool
    {
        return true;
    }

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            ...parent::data($company, $module, $activity),
            'identified' => Inertia::defer(fn () => $this->identified($company), 'board'),
        ];
    }

    private function identified(Company $company): int
    {
        $source = SisatActivity::firstWhere('slug', $this->sourceActivity());

        return $source === null ? 0 : Board::records($source, $company)
            ->filter(fn (SisatResult $case) => $this->mustBeRegistered($case))
            ->count();
    }
}
