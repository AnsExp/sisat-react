<?php

namespace App\Http\Sisat\WorkplaceAccidents;

use App\Enums\AccidentClosureReason;
use App\Enums\AccidentInvestigationProcedureStep;
use App\Enums\AccidentInvestigationProcedureType;
use App\Http\Resources\AccidentCaseResource;
use App\Http\Sisat\IncidentBoardData;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\AccidentNotice;
use App\Support\Boards\Board;
use Inertia\Inertia;

class AccidentInvestigationProcedure extends IncidentBoardData
{
    protected function stages(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }

    protected function types(): string
    {
        return AccidentInvestigationProcedureType::class;
    }

    protected function resource(): string
    {
        return AccidentCaseResource::class;
    }

    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        return [
            ...parent::data($company, $module, $activity),
            'closure_reasons' => array_map(fn (AccidentClosureReason $reason) => [
                'value' => $reason->value,
                'label' => $reason->label(),
                'description' => $reason->description(),
            ], AccidentClosureReason::cases()),
            'notices' => Inertia::defer(fn () => $this->notices($company, $activity), 'board'),
        ];
    }

    /**
     * Accidents notified within the legal term, out of those notified or
     * with the term expired (indicator 5.a.2).
     *
     * @return array{on_time: int, due: int, overdue: int}
     */
    private function notices(Company $company, SisatActivity $activity): array
    {
        $notices = Board::records($activity, $company)
            ->map(fn (SisatResult $case) => new AccidentNotice($case))
            ->filter(fn (AccidentNotice $notice) => $notice->isRequired());

        $overdue = $notices->filter(fn (AccidentNotice $notice) => $notice->isOverdue())->count();

        return [
            'on_time' => $notices->filter(fn (AccidentNotice $notice) => $notice->isOnTime())->count(),
            'due' => $notices->filter(fn (AccidentNotice $notice) => $notice->presentedOn() !== null)->count() + $overdue,
            'overdue' => $overdue,
        ];
    }
}
