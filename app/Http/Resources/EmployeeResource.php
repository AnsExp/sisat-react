<?php

namespace App\Http\Resources;

use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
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
     *     hired_at: string|null,
     *     fired_at: string|null,
     *     phone: string|null,
     *     email: string|null,
     *     gender: string|null,
     *     gender_label: string|null,
     *     work_aptitude: string|null,
     *     work_aptitude_label: string|null,
     *     last_femo_at: string|null,
     *     next_femo_at: string|null,
     *     femo_pending: bool,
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
            'hired_at' => $this->hired_at?->toDateString(),
            'fired_at' => $this->fired_at?->toDateString(),
            'phone' => $this->phone,
            'email' => $this->email,
            'gender' => $this->gender?->value,
            'gender_label' => $this->gender?->label(),
            'work_aptitude' => $this->work_aptitude?->value,
            'work_aptitude_label' => $this->work_aptitude?->label(),
            // Only with withLastFemo() or loadLastFemo().
            'last_femo_at' => $this->whenHas('last_femo_at', fn (?string $date) => $date ? Carbon::parse($date)->toDateString() : null),
            'next_femo_at' => $this->whenHas('last_femo_at', fn (?string $date) => $date ? Carbon::parse($date)->addYear()->toDateString() : null),
            'femo_pending' => $this->whenHas('last_femo_at', fn (?string $date) => $date === null || Carbon::parse($date)->lte(Employee::femoValidSince())),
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
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
