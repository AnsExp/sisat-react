<?php

namespace App\Http\Resources;

use App\Enums\WorkIncidentStatus;
use App\Enums\WorkIncidentType;
use App\Models\Employee;
use App\Models\SisatResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * A case of the "data review" board, stored in the data of a SisatResult.
 * The employee is read from the "employee" relation set by the page. Only
 * the filename of the evidence is exposed, not its storage path.
 *
 * @mixin SisatResult
 */
class WorkIncidentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{
     *     id: int,
     *     work_incident: string|null,
     *     work_incident_label: string,
     *     date: string|null,
     *     description: string|null,
     *     status: string,
     *     employee: array{id: int, full_name: string}|null,
     *     stages: array<string, array{
     *         reached_at: string,
     *         date: string|null,
     *         details: string|null,
     *         document: array{filename: string, sha256: string}|null,
     *     }|null>,
     * }
     */
    public function toArray(Request $request): array
    {
        $type = WorkIncidentType::tryFrom($this->data['work_incident'] ?? '');

        /** @var Employee|null $employee */
        $employee = $this->relationLoaded('employee') ? $this->getRelation('employee') : null;

        return [
            'id' => $this->id,
            'work_incident' => $type?->value,
            'work_incident_label' => $type?->label() ?? 'Sin tipo',
            'date' => $this->data['date'] ?? null,
            'description' => $this->data['description'] ?? null,
            'status' => $this->data['status'],
            'employee' => $employee === null ? null : [
                'id' => $employee->id,
                'full_name' => Str::squish($employee->display_name()),
            ],
            'stages' => collect(WorkIncidentStatus::cases())
                ->mapWithKeys(fn (WorkIncidentStatus $stage) => [$stage->value => $this->stageData($stage)])
                ->all(),
        ];
    }

    /**
     * What happened when the case reached the stage, or null if it has not.
     * Cases saved before the stages were stored use created_at as the
     * moment they were registered.
     *
     * @return array{reached_at: string, date: string|null, details: string|null, document: array{filename: string, sha256: string}|null}|null
     */
    private function stageData(WorkIncidentStatus $stage): ?array
    {
        $stageData = $this->stage($stage->value);
        $reachedAt = $this->stageAt($stage->value)
            ?? ($stage === WorkIncidentStatus::REGISTERED ? $this->created_at : null);

        if ($reachedAt === null) {
            return null;
        }

        $document = $stageData['document'] ?? null;

        return [
            'reached_at' => $reachedAt->toIso8601String(),
            'date' => $stageData['date'] ?? null,
            'details' => $stageData['details'] ?? null,
            'document' => $document === null ? null : [
                'filename' => $document['filename'],
                'sha256' => $document['sha256'],
            ],
        ];
    }
}
