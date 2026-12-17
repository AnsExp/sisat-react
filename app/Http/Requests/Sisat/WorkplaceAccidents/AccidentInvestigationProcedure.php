<?php

namespace App\Http\Requests\Sisat\WorkplaceAccidents;

use App\Enums\AccidentClosureReason;
use App\Enums\AccidentInvestigationProcedureStep;
use App\Enums\AccidentInvestigationProcedureType;
use App\Http\Requests\Sisat\IncidentBoardRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatResult;
use App\Support\AccidentClosure;
use App\Support\AccidentNotice;
use App\Support\Boards\Board;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Besides "store" and "advance", a case can be closed early with a reason
 * ("close") and an early closure can be undone ("reopen"). See
 * AccidentClosure.
 */
class AccidentInvestigationProcedure extends IncidentBoardRules
{
    protected function stages(): string
    {
        return AccidentInvestigationProcedureStep::class;
    }

    protected function types(): string
    {
        return AccidentInvestigationProcedureType::class;
    }

    protected function steps(): array
    {
        return ['store', 'advance', 'close', 'reopen'];
    }

    /**
     * A closed case does not advance.
     */
    protected function canAdvance(SisatResult $case): bool
    {
        return ! (new AccidentClosure($case))->isClosed();
    }

    protected function otherStepRules(Request $request, Company $company, SisatActivity $activity): array
    {
        $case = Board::find($activity, $company, $request->integer('result.id'));
        $closure = $case === null ? null : new AccidentClosure($case);

        $rules = [
            'result.id' => [
                'required',
                'integer',
                Rule::exists('sisat_results', 'id')
                    ->where('company_id', $company->id)
                    ->where('sisat_activity_id', $activity->id),
                'bail',
                function (string $attribute, mixed $value, Closure $fail) use ($request, $closure) {
                    if ($closure === null) {
                        return;
                    }

                    if ($request->input('step') === 'close' && $closure->isClosed()) {
                        $fail('El caso ya está cerrado. Revisa el tablero.');
                    }

                    if ($request->input('step') === 'reopen' && ! $closure->isClosedEarly()) {
                        $fail('Solo se reabre un caso cerrado con un motivo. Revisa el tablero.');
                    }
                },
            ],
            'details' => ['required', 'string', 'min:3', 'max:5000'],
        ];

        if ($request->input('step') === 'reopen') {
            return $rules;
        }

        $rules['reason'] = [
            'required',
            Rule::enum(AccidentClosureReason::class),
            function (string $attribute, mixed $value, Closure $fail) use ($case) {
                if ($case !== null && $value === AccidentClosureReason::IESS_QUALIFIED->value && (new AccidentNotice($case))->presentedOn() === null) {
                    $fail('Para cerrarlo como calificado por el IESS, primero registra el aviso a seguridad social.');
                }
            },
        ];
        $rules['date'] = ['required', 'date', 'before_or_equal:today'];
        $rules['document'] = ['nullable', 'file', 'mimetypes:application/pdf', 'max:2048'];

        if (isset($case?->data['date'])) {
            $rules['date'][] = 'after_or_equal:'.$case->data['date'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'reason.required' => 'Selecciona el motivo del cierre.',
            'reason.enum' => 'El motivo seleccionado no es válido.',
        ];
    }
}
