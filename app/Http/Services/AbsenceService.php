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
            $absence = $employee->absence()->create([
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'cause' => $data['cause'],
                'diagnosis_code' => $data['diagnosis_code'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['documents'] ?? [] as $document) {
                $absence->documents()->create([
                    'key' => Absence::DOCUMENT_KEY,
                    ...store_document($document),
                ]);
            }

            return $absence;
        });
    }
}
