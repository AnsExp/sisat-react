<?php

namespace App\Http\Resources;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Enums\AccidentInvestigationProcedureType;
use App\Support\AccidentNotice;
use Illuminate\Http\Request;

/**
 * A case of the "accident investigation procedure" board, with the deadline
 * of its notice to the social security while it is pending.
 */
class AccidentCaseResource extends WorkIncidentResource
{
    protected function stages(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }

    protected function types(): string
    {
        return AccidentInvestigationProcedureType::class;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $notice = new AccidentNotice($this->resource);
        $isPending = $notice->isRequired() && $notice->presentedOn() === null;

        return [
            ...parent::toArray($request),
            'pending_notice' => $isPending ? [
                'due' => $notice->dueDate(),
                'is_overdue' => $notice->isOverdue(),
            ] : null,
        ];
    }
}
