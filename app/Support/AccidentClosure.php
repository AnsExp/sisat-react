<?php

namespace App\Support;

use App\Enums\AccidentClosureReason;
use App\Enums\AccidentInvestigationProcedureStep;
use App\Models\SisatResult;

/**
 * Closure of an accident case (literal 5.a). A case is closed when its
 * corrective actions are closed (the last stage) or when it was closed
 * early with a reason, kept in data.closure:
 *
 *   data.closure = ['reason', 'date', 'details', 'document', 'at', 'user_id']
 *
 * Reopening moves the closure to data.closure_history with the reopening
 * ('reopened' => ['at', 'user_id', 'details']), so nothing is lost.
 */
final class AccidentClosure
{
    public function __construct(private readonly SisatResult $case) {}

    public function isClosed(): bool
    {
        return $this->reachedLastStage() || $this->isClosedEarly();
    }

    public function isClosedEarly(): bool
    {
        return $this->reason() !== null;
    }

    public function reachedLastStage(): bool
    {
        return ($this->case->data['status'] ?? null) === AccidentInvestigationProcedureStep::CLOSED_ACTIONS->value;
    }

    /**
     * Reason of the early closure, or null if it was not closed early.
     */
    public function reason(): ?AccidentClosureReason
    {
        return AccidentClosureReason::tryFrom($this->case->data['closure']['reason'] ?? '');
    }

    /**
     * Whether the case counts in the indicators and the dashboard: every
     * case but the erroneous ones.
     */
    public function counts(): bool
    {
        return $this->reason()?->counts() ?? true;
    }
}
