<?php

namespace App\Http\Requests\Sisat;

use App\Enums\Concerns\StepFlow;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Support\StepChecklist;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Rules of a step checklist board. "toggle" checks or unchecks a step,
 * "evidence" attaches a document to a step and, when the user enters the
 * items, "store" adds one and "delete" removes it. Each activity extends it
 * in App\Http\Requests\Sisat\{Module}\{Activity}.
 */
abstract class StepChecklistRules implements SisatRules
{
    /**
     * @return class-string<StepFlow>
     */
    abstract protected function steps(): string;

    protected function itemsAreEntered(): bool
    {
        return false;
    }

    /**
     * Values of "step" the board accepts. An activity that adds its own
     * actions extends this list and its rules.
     *
     * @return list<string>
     */
    protected function actions(): array
    {
        return $this->itemsAreEntered() ? ['store', 'toggle', 'evidence', 'delete'] : ['toggle', 'evidence'];
    }

    public function rules(Request $request, Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $rules = ['step' => ['required', 'string', Rule::in($this->actions()), 'bail']];

        if ($request->input('step') === 'store') {
            $rules['name'] = ['required', 'string', 'max:120', $this->notListedYet($company, $activity)];
        }

        if (in_array($request->input('step'), ['toggle', 'evidence', 'delete'], true)) {
            $rules['result.id'] = ['required', 'integer', $this->itemOf($company, $activity)];
        }

        if ($request->input('step') === 'toggle') {
            $rules['stage'] = ['required', Rule::enum($this->steps())];
            $rules['checked'] = ['required', 'boolean'];
        }

        if ($request->input('step') === 'evidence') {
            $rules['stage'] = ['required', Rule::enum($this->steps())];
            $rules['document'] = ['required', 'file', 'max:2048'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'name.max' => 'El nombre no debe exceder los :max caracteres.',
            'result.id.required' => 'El ítem no existe.',
            'result.id.exists' => 'El ítem no existe.',
            'stage.required' => 'Selecciona el paso.',
            'stage.enum' => 'El paso seleccionado no es válido.',
            'checked.required' => 'Indica si el paso se marca o se desmarca.',
            'checked.boolean' => 'Indica si el paso se marca o se desmarca.',
            'document.required' => 'Selecciona el archivo de la evidencia.',
            'document.file' => 'La evidencia debe ser un archivo.',
            'document.max' => 'La evidencia no debe pesar más de 2 MB.',
        ];
    }

    /**
     * The item must be a record of this company in this activity.
     */
    protected function itemOf(Company $company, SisatActivity $activity): Exists
    {
        return Rule::exists('sisat_results', 'id')
            ->where('company_id', $company->id)
            ->where('sisat_activity_id', $activity->id);
    }

    /**
     * The same item can not be listed twice (case insensitive).
     */
    private function notListedYet(Company $company, SisatActivity $activity): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($company, $activity) {
            $name = mb_strtolower(trim((string) $value));
            $isListed = StepChecklist::enteredItems($activity, $company)
                ->contains(fn (SisatResult $record) => mb_strtolower($record->data['item']['name']) === $name);

            if ($isListed) {
                $fail('Este ítem ya está en la lista.');
            }
        };
    }
}
