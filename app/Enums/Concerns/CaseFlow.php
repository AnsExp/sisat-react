<?php

namespace App\Enums\Concerns;

/**
 * Stages of a board of cases: a StepFlow whose stages also have a hint for
 * the details written when a case reaches them.
 */
interface CaseFlow extends StepFlow
{
    public function detailHint(): string;
}
