<?php

namespace App\Http\Services\Sisat\WorkplaceAccidents;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Http\Services\Sisat\IncidentBoardResult;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use App\Support\Boards\Board;

/**
 * Accident cases: besides advancing, a case can be closed early with a
 * reason and reopened (see AccidentClosure).
 */
class AccidentInvestigationProcedure extends IncidentBoardResult
{
    protected function stages(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }

    protected function storeOtherStep(Company $company, SisatActivity $activity, array $validated): SisatResult
    {
        $case = $activity->results()
            ->where('company_id', $company->id)
            ->lockForUpdate()
            ->findOrFail((int) $validated['result']['id']);

        $data = $case->data;

        if ($validated['step'] === 'close') {
            $data['closure'] = [
                ...Board::stamp(),
                'reason' => $validated['reason'],
                'date' => $validated['date'],
                'details' => $validated['details'],
                'document' => $this->storeDocument($case, $validated['document'] ?? null),
            ];
        } else {
            $data['closure_history'] = [
                ...($data['closure_history'] ?? []),
                [...$data['closure'], 'reopened' => [...Board::stamp(), 'details' => $validated['details']]],
            ];
            unset($data['closure']);
        }

        $case->update(['data' => $data]);

        return $case;
    }
}
