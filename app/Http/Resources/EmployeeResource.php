<?php

namespace App\Http\Resources;

use App\Enums\Laterality;
use App\Models\Employee;
use App\Models\EmployeeVitalSign;
use App\Models\EmployeeVulnerability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @mixin Employee
 */
class EmployeeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     key: string,
     *     first_name: string,
     *     second_first_name: string|null,
     *     last_name: string,
     *     second_last_name: string|null,
     *     full_name: string,
     *     id_card: string,
     *     birthday: string|null,
     *     phone: string|null,
     *     email: string|null,
     *     gender: string|null,
     *     gender_label: string|null,
     *     company_id: int,
     *     workspace_id: int,
     *     position_id: int,
     *     ciuo_id: int|null,
     *     company: mixed,
     *     workspace: mixed,
     *     position: mixed,
     *     ciuo: mixed,
     *     documents: mixed,
     *     vulnerabilities: mixed,
     *     current_vulnerability: mixed,
     *     vital_signs: mixed,
     *     created_at: string|null,
     *     updated_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'first_name' => $this->first_name,
            'second_first_name' => $this->second_first_name,
            'last_name' => $this->last_name,
            'second_last_name' => $this->second_last_name,
            'full_name' => Str::squish($this->display_name()),
            'id_card' => $this->id_card,
            'birthday' => $this->birthday?->toDateString(),
            'phone' => $this->phone,
            'email' => $this->email,
            'gender' => $this->gender?->value,
            'gender_label' => $this->gender?->label(),
            'company_id' => $this->company_id,
            'workspace_id' => $this->workspace_id,
            'position_id' => $this->position_id,
            'ciuo_id' => $this->ciuo_id,
            'company' => $this->whenLoaded('company', fn ($company) => CompanyResource::make($company)->resolve()),
            'workspace' => $this->whenLoaded('workspace', fn ($workspace) => WorkspaceResource::make($workspace)->resolve()),
            'position' => $this->whenLoaded('position', fn ($position) => PositionResource::make($position)->resolve()),
            'ciuo' => $this->whenLoaded('ciuo', fn ($ciuo) => CiuoResource::make($ciuo)->resolve()),
            'documents' => $this->whenLoaded('documents', fn ($documents) => DocumentResource::collection($documents)->resolve()),
            'vulnerabilities' => $this->whenLoaded('employeeVulnerability', fn ($vulnerabilities) => EmployeeVulnerabilityResource::collection($vulnerabilities)->resolve()),
            'current_vulnerability' => $this->whenLoaded('currentVulnerability', fn (?EmployeeVulnerability $vulnerability) => $vulnerability
                ? EmployeeVulnerabilityResource::make($vulnerability)->resolve()
                : null),
            'vital_signs' => $this->whenLoaded('vitalSigns', fn (Collection $vitalSigns) => $this->vitalSignsOf($vitalSigns)),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * The vital signs of the employee, with every known key present.
     *
     * @param  Collection<int, EmployeeVitalSign>  $vitalSigns
     * @return array{
     *     height: string|null,
     *     weight: string|null,
     *     laterality: string|null,
     *     laterality_label: string|null,
     *     blood_type: string|null,
     * }
     */
    private function vitalSignsOf(Collection $vitalSigns): array
    {
        $values = $vitalSigns->pluck('value', 'key');

        return [
            'height' => $values->get('height'),
            'weight' => $values->get('weight'),
            'laterality' => $values->get('laterality'),
            'laterality_label' => Laterality::tryFrom((string) $values->get('laterality'))?->label(),
            'blood_type' => $values->get('blood_type'),
        ];
    }
}
