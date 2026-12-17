<?php

namespace App\Support;

use App\Enums\AccidentInvestigationProcedureStep;
use App\Enums\AccidentInvestigationProcedureType;
use App\Models\SisatResult;
use Illuminate\Support\Carbon;

/**
 * Notice of a work accident to the social security (IESS). The incidents
 * are not notified.
 */
final class AccidentNotice
{
    /**
     * Legal term, in working days from the accident (procedure
     * PRO-SISAT-05a, phase 2), without the holidays of the company.
     */
    public const WORKING_DAYS = 10;

    public function __construct(private readonly SisatResult $case) {}

    /**
     * Only the accidents are notified, unless the case was closed early as
     * not applicable or erroneous.
     */
    public function isRequired(): bool
    {
        $isAccident = AccidentInvestigationProcedureType::tryFrom($this->case->data['work_incident'] ?? '')?->isAccident() ?? false;

        return $isAccident && ((new AccidentClosure($this->case))->reason()?->keepsNotice() ?? true);
    }

    /**
     * Last day to present the notice, as Y-m-d.
     */
    public function dueDate(): string
    {
        return WorkingDays::for($this->case->company_id)
            ->addWorkingDays(Carbon::parse($this->case->data['date']), self::WORKING_DAYS)
            ->toDateString();
    }

    /**
     * Day the notice was presented, as Y-m-d, or null if it has not been.
     */
    public function presentedOn(): ?string
    {
        return $this->case->stage(AccidentInvestigationProcedureStep::SOCIAL_SECURITY->value)['date'] ?? null;
    }

    public function isOnTime(): bool
    {
        return $this->presentedOn() !== null && $this->presentedOn() <= $this->dueDate();
    }

    public function isOverdue(): bool
    {
        return $this->presentedOn() === null && $this->dueDate() < now()->toDateString();
    }
}
