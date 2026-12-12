<?php

namespace App\Http\Resources;

use App\Models\Employee;
use App\Models\SisatResult;
use App\Support\Boards\Board;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * A case of a "cases" board, stored in the data of a SisatResult. The
 * "activity" and "employee" relations are set by CaseBoardData. Only the
 * filename of the evidence is exposed, not its storage path.
 *
 * @mixin SisatResult
 */
class CaseResource extends JsonResource
{
    /**
     * Stages of the board, in the order of the flow.
     *
     * @return list<string>
     */
    protected function stageValues(): array
    {
        return array_keys(Board::config($this->activity, 'cases')['stages']);
    }

    /**
     * Type of the case and its label.
     *
     * @return array<string, string|null>
     */
    protected function typeFields(): array
    {
        $type = $this->data['type'] ?? '';
        $label = Board::config($this->activity, 'cases')['types'][$type] ?? null;

        return [
            'type' => $label === null ? null : $type,
            'type_label' => $label ?? 'Sin tipo',
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Employee|null $employee */
        $employee = $this->relationLoaded('employee') ? $this->getRelation('employee') : null;

        return [
            'id' => $this->id,
            ...$this->typeFields(),
            'date' => $this->data['date'] ?? null,
            'description' => $this->data['description'] ?? null,
            'status' => $this->data['status'],
            'employee' => $employee === null ? null : [
                'id' => $employee->id,
                'full_name' => Str::squish($employee->display_name()),
            ],
            'stages' => collect($this->stageValues())
                ->mapWithKeys(fn (string $stage, int $index) => [$stage => $this->stageData($stage, $index === 0)])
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
    private function stageData(string $stage, bool $isFirst): ?array
    {
        $stageData = $this->stage($stage);
        $reachedAt = $this->stageAt($stage) ?? ($isFirst ? $this->created_at : null);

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
