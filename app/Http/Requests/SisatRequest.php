<?php

namespace App\Http\Requests;

use App\Enums\WorkStaff;
use App\Http\Requests\Sisat\SisatRules;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Support\CurrentCompany;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Result of a SISAT activity. Its rules come from the activity's own class,
 * App\Http\Requests\Sisat\{Module}\{Activity}.
 */
class SisatRequest extends FormRequest
{
    private ?SisatRules $activityRules = null;

    /**
     * The activity must belong to the module and have its own rules: an activity
     * without rules does not take results. Both cases are not found. Then the
     * user needs the permission of the staff in charge of the activity: the
     * medical activities ask for update.sisat-medical, the others for
     * update.sisat-security.
     */
    public function authorize(): bool
    {
        abort_unless($this->activity()->sisat_module_id === $this->module()->id, 404);
        abort_unless($this->rulesClass() !== null, 404);

        return (bool) $this->user()?->can($this->activity()->responsable === WorkStaff::PROFESSIONAL_MEDICAL
            ? 'update.sisat-medical'
            : 'update.sisat-security');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->activityRules()->rules($this, $this->company(), $this->module(), $this->activity());
    }

    /**
     * Messages of the activity's rules class, when it defines them.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $rules = $this->activityRules();

        return method_exists($rules, 'messages') ? $rules->messages() : [];
    }

    /**
     * Attribute names of the activity's rules class, when it defines them.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $rules = $this->activityRules();

        return method_exists($rules, 'attributes') ? $rules->attributes() : [];
    }

    /**
     * The rules class of the activity, the same instance for the rules, the
     * messages and the attributes.
     */
    private function activityRules(): SisatRules
    {
        return $this->activityRules ??= app($this->rulesClass());
    }

    /**
     * @return class-string<SisatRules>|null
     */
    private function rulesClass(): ?string
    {
        $class = 'App\\Http\\Requests\\Sisat\\'.Str::pascal($this->module()->slug).'\\'.Str::pascal($this->activity()->slug);

        return class_exists($class) && is_subclass_of($class, SisatRules::class) ? $class : null;
    }

    /**
     * The company the user is working on: SISAT routes do not carry it.
     */
    private function company(): Company
    {
        return CurrentCompany::get($this);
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
