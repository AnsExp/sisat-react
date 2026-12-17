<?php

namespace App\Http\Services;

use App\Models\Document;
use App\Models\Employee;
use App\Models\VulnerabilityGroup;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FemoService
{
    /**
     * Key of the full evaluation (sections A to P): it has health data.
     */
    public const EVALUATION_KEY = 'femo_evaluation';

    /**
     * Key of the fitness certificate: it never shows diagnoses.
     */
    public const CERTIFICATE_KEY = 'femo_certificate';

    /**
     * Fills the state occupational evaluation form and its fitness
     * certificate with the evaluation, saves both PDF and keeps them as
     * documents of the employee. The priority care are the vulnerability
     * groups of the employee in force on the attention day.
     *
     * The worker signature (a JPEG data URL, see SignatureImage) is stamped
     * on both PDF and never saved: it is not part of the snapshot.
     *
     * @param  array<string, mixed>  $evaluation
     * @return array{0: Document, 1: Document} The certificate and the evaluation.
     */
    public function store(Employee $employee, array $evaluation, ?string $workerSignature = null): array
    {
        return DB::transaction(function () use ($employee, $evaluation, $workerSignature) {

            $attendedAt = Carbon::parse($evaluation['attended_at'])->toDateString();
            // Computed, not typed: kept with the evaluation and printed on the PDF.
            $evaluation['body_mass_index'] = self::bodyMassIndex($evaluation['weight'], $evaluation['height']);

            $employee->load(['company.ciiu', 'workspace', 'position', 'ciuo']);

            $params = [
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
                'workerSignature' => $workerSignature,
            ];

            $femoEvaluation = Pdf::loadView('documents.femo-evaluation', $params)->setPaper('A4')->output();
            $femoCertification = Pdf::loadView('documents.femo-certificate', $params)->setPaper('A4')->output();

            $evaluationSha256 = sha256($femoEvaluation);
            $certificationSha256 = sha256($femoCertification);

            $evaluationFilepath = "{$evaluationSha256}.pdf";
            $certificationFilepath = "{$certificationSha256}.pdf";

            storage()->put($evaluationFilepath, $femoEvaluation);
            storage()->put($certificationFilepath, $femoCertification);

            $documentCertificate = $employee->documents()->firstOrCreate(['sha256' => $certificationSha256], [
                'key' => self::CERTIFICATE_KEY,
                'snapshot' => $evaluation,
                'filename' => "certification-femo-{$employee->id_card}-{$attendedAt}.pdf",
                'filepath' => $certificationFilepath,
            ]);

            $documentEvaluation = $employee->documents()->firstOrCreate(['sha256' => $evaluationSha256], [
                'key' => self::EVALUATION_KEY,
                'snapshot' => $evaluation,
                'filename' => "evaluation-femo-{$employee->id_card}-{$attendedAt}.pdf",
                'filepath' => $evaluationFilepath,
            ]);

            $employee->update(['work_aptitude' => $evaluation['aptitude']]);

            return [$documentCertificate, $documentEvaluation];
        });
    }

    /**
     * Body mass index (kg/m²) from the weight in kilograms and the height in
     * centimeters, with one decimal.
     */
    public static function bodyMassIndex(float|int|string $weight, float|int|string $height): float
    {
        return round((float) $weight / (((float) $height / 100) ** 2), 1);
    }
}
