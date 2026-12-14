<?php

namespace App\Http\Resources;

use App\Models\Absence;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Absence
 */
class AbsenceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     employee_id: int,
     *     starts_on: string,
     *     ends_on: string,
     *     days: int,
     *     cause: string,
     *     cause_label: string,
     *     is_medical: bool,
     *     diagnosis_code: string|null,
     *     notes: string|null,
     *     employee: mixed,
     *     documents: mixed,
     *     created_at: string|null,
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'starts_on' => $this->starts_on->toDateString(),
            'ends_on' => $this->ends_on->toDateString(),
            'days' => $this->days(),
            'cause' => $this->cause->value,
            'cause_label' => $this->cause->label(),
            'is_medical' => $this->cause->isMedical(),
            'diagnosis_code' => $this->diagnosis_code,
            'notes' => $this->notes,
            'employee' => $this->whenLoaded('employee', fn ($employee) => EmployeeResource::make($employee)->resolve()),
            'documents' => $this->whenLoaded('documents', fn ($documents) => DocumentResource::collection($documents)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
