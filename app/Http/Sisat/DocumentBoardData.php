<?php

namespace App\Http\Sisat;

use App\Enums\DocumentStage;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Modules\ActivityCalculator;
use App\Support\Boards\Board;
use Inertia\Inertia;

/**
 * Props of a "document" board (config/sisat_boards.php): the stage, the
 * minimum contents and the versions of a document the company keeps current.
 * Each activity extends it in App\Http\Sisat\{Module}\{Activity}.
 */
class DocumentBoardData implements ActivityData
{
    public function data(Company $company, SisatModule $module, SisatActivity $activity): array
    {
        $config = Board::config($activity, 'document');

        return [
            'suggestions' => $config['suggestions'] ?? [],
            'progress' => Inertia::defer(fn () => ActivityCalculator::calculate($company, $activity)),
            'lifecycle' => Inertia::defer(fn () => $this->lifecycle(
                Board::records($activity, $company)->sortBy('id')->first(),
                $config['checklist'],
            )),
        ];
    }

    /**
     * State of the document. Without a record yet, it is an empty draft: the
     * record is created with the first change.
     *
     * @param  array<string, string>  $checklist
     * @return array<string, mixed>
     */
    private function lifecycle(?SisatResult $record, array $checklist): array
    {
        $data = $record->data ?? [];
        $stage = DocumentStage::tryFrom($data['stage'] ?? '') ?? DocumentStage::DRAFT;
        $next = $stage->next();
        $checks = array_intersect_key($data['checks'] ?? [], $checklist);
        $isComplete = count($checks) === count($checklist);

        return [
            'stage' => $stage->value,
            'stages' => array_map(fn (DocumentStage $case) => [
                'value' => $case->value,
                'label' => $case->label(),
                // A stage reached before going back to review is no longer current.
                'reached_at' => $stage->hasReached($case) ? ($data['stages'][$case->value]['at'] ?? null) : null,
            ], DocumentStage::cases()),
            'next' => $next === null ? null : [
                'label' => $next->actionLabel(),
                'is_allowed' => $isComplete || ! $next->needsAllContents(),
            ],
            'contents' => collect($checklist)->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'is_checked' => isset($checks[$key]),
            ])->values()->all(),
            'versions' => collect($data['versions'] ?? [])
                ->values()
                ->map(fn (array $version, int $index) => [
                    'number' => $index + 1,
                    'name' => $version['name'],
                    'notes' => $version['notes'],
                    'uploaded_at' => $version['at'],
                    'document' => [
                        'filename' => $version['document']['filename'],
                        'sha256' => $version['document']['sha256'],
                    ],
                ])
                ->reverse()
                ->values()
                ->all(),
        ];
    }
}
