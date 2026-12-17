<?php

namespace App\Http\Resources;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Enums\AccidentInvestigationProcedureType;
use App\Support\AccidentClosure;
use App\Support\AccidentNotice;
use Illuminate\Http\Request;

/**
 * A case of the "accident investigation procedure" board, with the deadline
 * of its notice to the social security while it is pending and its early
 * closure, if any.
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
        $closure = new AccidentClosure($this->resource);
        $closed = $this->data['closure'] ?? null;
        $document = $closed['document'] ?? null;

        return [
            ...parent::toArray($request),
            'pending_notice' => $isPending ? [
                'due' => $notice->dueDate(),
                'is_overdue' => $notice->isOverdue(),
            ] : null,
            'is_closed' => $closure->isClosed(),
            'closure' => $closure->isClosedEarly() ? [
                'reason' => $closure->reason()->value,
                'reason_label' => $closure->reason()->label(),
                'date' => $closed['date'] ?? null,
                'details' => $closed['details'] ?? null,
                'document' => $document === null ? null : [
                    'filename' => $document['filename'],
                    'sha256' => $document['sha256'],
                ],
            ] : null,
            'reopenings' => count($this->data['closure_history'] ?? []),
        ];
    }
}
