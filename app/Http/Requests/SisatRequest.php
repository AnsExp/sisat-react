<?php

namespace App\Http\Requests;

use App\Http\Requests\Sisat\SisatRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Result of a SISAT activity. Its rules come from the activity's own class,
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class SisatRequest extends FormRequest
{
    /**
     * The activity must belong to the module and have its own rules: an activity
     * without rules does not take results. Both cases are not found.
     */
    public function authorize(): bool
    {
        abort_unless($this->activity()->sisat_module_id === $this->module()->id, 404);
        abort_unless($this->rulesClass() !== null, 404);

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var SisatRules $rules */
        $rules = app($this->rulesClass());

        return $rules->rules($this, $this->company(), $this->module(), $this->activity());
    }

    /**
     * @return class-string<SisatRules>|null
     */
    private function rulesClass(): ?string
    {
        $class = 'App\\Http\\Requests\\Sisat\\'.Str::pascal($this->module()->slug).'\\'.Str::pascal($this->activity()->slug);

        return class_exists($class) && is_subclass_of($class, SisatRules::class) ? $class : null;
    }

    private function company(): Company
    {
        return $this->route('company');
    }

    private function module(): SisatModule
    {
        return $this->route('module');
    }

    private function activity(): SisatActivity
    {
        return $this->route('activity');
    }
}
