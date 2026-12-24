<?php

namespace Database\Seeders\Concerns;

use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use Illuminate\Support\Carbon;

/**
 * One sample PDF per company, shared by everything the seeders attach, so the
 * seed does not write thousands of files.
 */
trait SharesSampleDocument
{
    use WritesSimplePdf;

    /** @var array<int, Document> By company id. */
    private array $sampleDocuments = [];

    /**
     * The sample document of the company, the same one for every seeder.
     */
    private function sampleDocument(Company $company): Document
    {
        $filename = 'Documento de ejemplo.pdf';

        return $this->sampleDocuments[$company->id] ??= Document::query()
            ->whereBelongsTo($company)
            ->where('filename', $filename)
            ->first()
            ?? put_document($this->pdf('Documento de ejemplo', [
                "Empresa: {$company->name}",
                'Generado por los seeders: no contiene datos reales.',
            ]), $filename, $company);
    }

    /**
     * A document of the employee with its own key, name and date (they decide
     * whether an evaluation is current and who can open it) and the file of
     * the sample.
     *
     * @param  array<string, mixed>|null  $snapshot
     */
    private function attachDatedSample(Employee $employee, Company $company, string $key, string $filename, Carbon $at, ?array $snapshot = null): void
    {
        $document = new Document([
            'company_id' => $company->id,
            'key' => $key,
            'snapshot' => $snapshot,
            'filename' => $filename,
            'filepath' => $this->sampleDocument($company)->filepath,
        ]);
        $document->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
        $employee->documents()->attach($document);
    }
}
