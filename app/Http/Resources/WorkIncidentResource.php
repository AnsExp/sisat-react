<?php

namespace App\Http\Resources;

use App\Enums\Concerns\CaseFlow;
use App\Enums\WorkIncidentStatus;
use App\Enums\WorkIncidentType;
use App\Models\Employee;
use App\Models\SisatResult;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * A case of a board of incidents, stored in the data of a SisatResult.
 * The employee is read from the "employee" relation set by the page. Only
 * the filename of the evidence is exposed, not its storage path.
 *
 * @mixin SisatResult
 */
class WorkIncidentResource extends JsonResource
{
    /**
     * Stages of the board; the ones of "data review" by default.
     *
     * @return class-string<CaseFlow>
     */
    protected function stages(): string
    {
        return WorkIncidentStatus::class;
    }

    /**
     * Types of case of the board.
     *
     * @return class-string<BackedEnum>
     */
    protected function types(): string
    {
        return WorkIncidentType::class;
    }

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
        $type = $this->types()::tryFrom($this->data['work_incident'] ?? '');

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
            'stages' => collect($this->stages()::cases())
                ->mapWithKeys(fn (CaseFlow $stage) => [$stage->value => $this->stageData($stage)])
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
    private function stageData(CaseFlow $stage): ?array
    {
        $stageData = $this->stage($stage->value);
        $reachedAt = $this->stageAt($stage->value)
            ?? ($stage->isFirst() ? $this->created_at : null);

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
