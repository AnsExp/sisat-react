<?php

namespace App\Http\Services;

use App\Models\Absence;
use App\Models\Employee;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class AbsenceService
{
    /**
     * Registers an absence of the employee with its documents.
     *
     * @param  array{
     *     starts_on: string,
     *     ends_on: string,
     *     cause: string,
     *     diagnosis_code?: string|null,
     *     notes?: string|null,
     *     documents?: list<UploadedFile>,
     * }  $data
     */
    public function store(Employee $employee, array $data): Absence
    {
        return DB::transaction(function () use ($employee, $data) {
            /** @var Absence $absence */
            $absence = $employee->absence()->create($this->attributes($data));

            $this->attachDocuments($absence, $data['documents'] ?? []);

            return $absence;
        });
    }

    /**
     * Updates the absence. The documents sent are added to the ones it
     * already has.
     *
     * @param  array{
     *     starts_on: string,
     *     ends_on: string,
     *     cause: string,
     *     diagnosis_code?: string|null,
     *     notes?: string|null,
     *     documents?: list<UploadedFile>,
     * }  $data
     */
    public function update(Absence $absence, array $data): Absence
    {
        return DB::transaction(function () use ($absence, $data) {
            $absence->update($this->attributes($data));

            $this->attachDocuments($absence, $data['documents'] ?? []);

            return $absence;
        });
    }

    /**
     * Deletes the absence and the records of its documents. The files stay
     * on disk: documents are evidence and are never physically deleted.
     */
    public function destroy(Absence $absence): void
    {
        DB::transaction(function () use ($absence) {
            $absence->documents()->get()->each->delete();
            $absence->delete();
        });
    }

    /**
     * Absences of the employee this year and the days they cover inside
     * the year, in total and by medical cause.
     *
     * @return array{year: int, absences: int, days: int, medical_days: int}
     */
    public function yearSummary(Employee $employee): array
    {
        $yearStart = today()->startOfYear();
        $yearEnd = today()->endOfYear()->startOfDay();
        $thisYear = $employee->absence()
            ->overlapping($yearStart->toDateString(), $yearEnd->toDateString())
            ->get();

        return [
            'year' => $yearStart->year,
            'absences' => $thisYear->count(),
            'days' => $thisYear->sum(fn (Absence $absence) => $absence->daysBetween($yearStart, $yearEnd)),
            'medical_days' => $thisYear
                ->filter(fn (Absence $absence) => $absence->cause->isMedical())
                ->sum(fn (Absence $absence) => $absence->daysBetween($yearStart, $yearEnd)),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{starts_on: string, ends_on: string, cause: string, diagnosis_code: string|null, notes: string|null}
     */
    private function attributes(array $data): array
    {
        return [
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'cause' => $data['cause'],
            'diagnosis_code' => $data['diagnosis_code'] ?? null,
            'notes' => $data['notes'] ?? null,
        ];
    }

    /**
     * @param  list<UploadedFile>  $documents
     */
    private function attachDocuments(Absence $absence, array $documents): void
    {
        foreach ($documents as $document) {
            $absence->documents()->create([
                'key' => Absence::DOCUMENT_KEY,
                ...store_document($document),
            ]);
        }
    }
}
