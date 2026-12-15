<?php

namespace App\Http\Services;

use App\Models\Document;
use App\Models\Employee;
use App\Models\VulnerabilityGroup;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;

class FemoService
{
    /**
     * Key of the FEMO documents of an employee.
     */
    public const DOCUMENT_KEY = 'femo_document';

    /**
     * Fills the state occupational evaluation form (and its certificate) with
     * the evaluation, saves the PDF and keeps it as a document of the
     * employee. The priority care are the vulnerability groups of the
     * employee in force on the attention day.
     *
     * @param  array<string, mixed>  $evaluation
     */
    public function store(Employee $employee, array $evaluation): Document
    {
        $attendedAt = Carbon::parse($evaluation['attended_at'])->toDateString();

        $employee->load(['company.ciiu', 'workspace', 'position', 'ciuo']);

        $pdf = Pdf::loadView('documents.occupational-certificate', [
            'employee' => $employee,
            'evaluation' => $evaluation,
            'vulnerabilityGroups' => VulnerabilityGroup::query()->orderBy('name')->get(),
            'priorityCareGroupIds' => $employee->employeeVulnerability()
                ->overlapping($attendedAt, $attendedAt)
                ->pluck('vulnerability_group_id')
                ->unique()
                ->values()
                ->all(),
            'issuedAt' => now(),
        ])->setPaper('a4')->output();

        $sha256 = sha256($pdf);
        $filepath = "{$sha256}.pdf";

        storage()->put($filepath, $pdf);

        /*
         * The same PDF twice (e.g. a double submit in the same second) is the
         * same document: sha256 is unique.
         */
        return $employee->documents()->firstOrCreate(['sha256' => $sha256], [
            'key' => self::DOCUMENT_KEY,
            'snapshot' => $evaluation,
            'filename' => "evaluacion-ocupacional-{$employee->id_card}-{$attendedAt}.pdf",
            'filepath' => $filepath,
        ]);
    }
}
