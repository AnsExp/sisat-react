<?php

namespace App\Http\Services;

use App\Enums\EmployeeDocumentType;
use App\Enums\EvaluationType;
use App\Enums\WorkAptitude;
use App\Models\Absence;
use App\Models\Document;
use App\Models\Employee;
use App\Models\EmployeeVulnerability;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The history of an employee in the company, the latest first: hire and
 * dismissal, FEMO evaluations (type and aptitude, never diagnoses),
 * absences, vulnerability groups and uploaded documents, with only what the
 * user can read.
 *
 * @phpstan-type TimelineDocument array{id: int, filename: string}
 * @phpstan-type TimelineEvent array{date: string, type: string, title: string, detail: string|null, documents: list<TimelineDocument>}
 */
class EmployeeTimelineService
{
    /**
     * Order of the events of the same day, the first shown on top.
     */
    private const TYPE_ORDER = ['fired', 'femo', 'absence', 'vulnerability_end', 'vulnerability_start', 'document', 'hired'];

    /**
     * @return list<TimelineEvent>
     */
    public function build(Employee $employee, User $user): array
    {
        $documents = $employee->documents()->visibleIn($employee->company, $user)->orderBy('created_at')->get();
        $femoDocuments = $documents->whereIn('key', [FemoService::EVALUATION_KEY, FemoService::CERTIFICATE_KEY]);

        return collect([
            $this->event($employee->hired_at, 'hired', 'Ingreso a la empresa'),
            $employee->fired_at ? $this->event($employee->fired_at, 'fired', 'Despido') : null,
            ...$this->femoEvents($femoDocuments),
            ...$documents->diff($femoDocuments)->map(fn (Document $document) => $this->event(
                $document->date(),
                'document',
                EmployeeDocumentType::tryFrom((string) $document->key)?->label() ?? 'Documento subido',
                null,
                [$document],
            )),
            ...($user->can('read.absences') ? $this->absenceEvents($employee) : []),
            ...$this->vulnerabilityEvents($employee),
        ])
            ->filter()
            ->sortBy([
                ['date', 'desc'],
                fn (array $a, array $b) => array_search($a['type'], self::TYPE_ORDER) <=> array_search($b['type'], self::TYPE_ORDER),
            ])
            ->values()
            ->all();
    }

    /**
     * One event per evaluation, with its evaluation and certificate.
     *
     * @param  Collection<int, Document>  $documents
     * @return list<TimelineEvent>
     */
    private function femoEvents(Collection $documents): array
    {
        return $documents
            ->groupBy(fn (Document $document) => ($document->snapshot['attended_at'] ?? null) ?: $document->created_at->toDateString())
            ->map(function (Collection $documents, string $date) {
                $snapshot = $documents->first()->snapshot ?? [];
                $type = EvaluationType::tryFrom($snapshot['evaluation_type'] ?? '');
                $aptitude = WorkAptitude::tryFrom($snapshot['aptitude'] ?? '');

                return $this->event(
                    Carbon::parse($date),
                    'femo',
                    'Evaluación FEMO'.($type ? ' · '.$type->label() : ''),
                    $aptitude?->label(),
                    $documents->sortBy(fn (Document $document) => $document->key === FemoService::EVALUATION_KEY ? 0 : 1)->all(),
                );
            })
            ->values()
            ->all();
    }

    /**
     * @return list<TimelineEvent>
     */
    private function absenceEvents(Employee $employee): array
    {
        return $employee->absence()->get()
            ->map(fn (Absence $absence) => $this->event(
                $absence->starts_on,
                'absence',
                'Ausencia · '.$absence->cause->label(),
                sprintf(
                    '%d %s, hasta el %s',
                    $absence->days(),
                    $absence->days() === 1 ? 'día' : 'días',
                    $absence->ends_on->format('d/m/Y'),
                ),
            ))
            ->all();
    }

    /**
     * The start of each vulnerability condition and its end, once it ended.
     *
     * @return list<TimelineEvent>
     */
    private function vulnerabilityEvents(Employee $employee): array
    {
        return $employee->employeeVulnerability()->with('vulnerabilityGroup')->get()
            ->flatMap(fn (EmployeeVulnerability $vulnerability) => [
                $this->event(
                    $vulnerability->valid_from,
                    'vulnerability_start',
                    'Ingresa al grupo «'.$vulnerability->vulnerabilityGroup->name.'»',
                    $vulnerability->valid_to
                        ? 'Vigente hasta el '.$vulnerability->valid_to->format('d/m/Y')
                        : 'Sin fecha de fin',
                ),
                $vulnerability->valid_to?->lt(today())
                    ? $this->event($vulnerability->valid_to, 'vulnerability_end', 'Sale del grupo «'.$vulnerability->vulnerabilityGroup->name.'»')
                    : null,
            ])
            ->filter()
            ->all();
    }

    /**
     * @param  iterable<Document>  $documents
     * @return TimelineEvent
     */
    private function event(Carbon $date, string $type, string $title, ?string $detail = null, iterable $documents = []): array
    {
        return [
            'date' => $date->toDateString(),
            'type' => $type,
            'title' => $title,
            'detail' => $detail,
            'documents' => collect($documents)
                ->map(fn (Document $document) => $document->reference())
                ->values()
                ->all(),
        ];
    }
}
