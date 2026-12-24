<?php

use App\Enums\AbsenceCause;
use App\Enums\WorkStaff;
use App\Http\Services\FemoService;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->otherCompany = createRoleCompany('Zeta');
});

/**
 * A user with the role in the company, working in it.
 */
function actingInCompany(string $role, Company $company): void
{
    $user = User::factory()->create();
    assignCompanyRole($user, $company, $role);

    test()->actingAs($user)->withSession(['current_company_id' => $company->id]);
}

function documentEmployee(Company $company): Employee
{
    return Employee::forceCreate([
        'first_name' => 'Ana',
        'last_name' => 'Pérez',
        'id_card' => sprintf('%010d', $company->id),
        'birthday' => '1990-01-01',
        'hired_at' => '2020-01-01',
        'company_id' => $company->id,
    ]);
}

/**
 * Stores the file as a document of the company of the owner.
 */
function attachDocument(Model $owner, string $content, string $filename, ?string $key = null): Document
{
    $company = $owner->company ?? $owner->employee->company;
    $document = put_document($content, $filename, $company, $key);
    $owner->documents()->attach($document);

    return $document;
}

function sisatActivity(): SisatActivity
{
    $module = SisatModule::forceCreate(['name' => 'Orientación', 'slug' => 'orientacion']);

    return SisatActivity::forceCreate([
        'name' => 'Diagnóstico',
        'slug' => 'diagnostico',
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [],
    ]);
}

test('a document of the current company is downloaded', function () {
    actingInCompany('manager', $this->company);
    $document = attachDocument(documentEmployee($this->company), '%PDF contrato', 'contrato.pdf');

    $this->get(route('document', $document))
        ->assertOk()
        ->assertDownload('contrato.pdf');
});

test('a document of another company is not found', function () {
    actingInCompany('manager', $this->company);
    $document = attachDocument(documentEmployee($this->otherCompany), '%PDF contrato', 'contrato.pdf');

    $this->get(route('document', $document))->assertNotFound();
});

test('the same file of two companies gives each one its own document', function () {
    actingInCompany('manager', $this->company);
    $foreign = attachDocument(documentEmployee($this->otherCompany), '%PDF procedimiento', 'de-zeta.pdf');
    $document = attachDocument(documentEmployee($this->company), '%PDF procedimiento', 'de-acme.pdf');

    expect($document->filepath)->not->toBe($foreign->filepath)->not->toContain('/');
    $this->get(route('document', $document))->assertDownload('de-acme.pdf');
    $this->get(route('document', $foreign))->assertNotFound();
});

test('a document of a sisat result of the company is downloaded', function () {
    actingInCompany('monitor', $this->company);
    $result = SisatResult::forceCreate(['company_id' => $this->company->id, 'sisat_activity_id' => sisatActivity()->id, 'data' => []]);
    $document = attachDocument($result, '%PDF evidencia', 'evidencia.pdf');

    $this->get(route('document', $document))->assertOk();
});

test('the certificate of an absence reaches the company through the employee', function () {
    actingInCompany('medical', $this->company);
    $absence = documentEmployee($this->company)->absence()->create([
        'starts_on' => '2026-12-01',
        'ends_on' => '2026-12-02',
        'cause' => AbsenceCause::COMMON_ILLNESS,
    ]);
    $document = attachDocument($absence, '%PDF certificado', 'certificado.pdf', 'absence_document');

    $this->get(route('document', $document))->assertOk();
});

test('a medical document needs the medical documents permission', function (string $role, int $status) {
    actingInCompany($role, $this->company);
    $document = attachDocument(documentEmployee($this->company), '%PDF femo', 'femo.pdf', FemoService::EVALUATION_KEY);

    $this->get(route('document', $document))->assertStatus($status);
})->with([
    'medical' => ['medical', 200],
    'manager' => ['manager', 404],
]);

test('an unknown document is not found', function () {
    actingInCompany('manager', $this->company);

    $this->get(route('document', 999))->assertNotFound();
});

test('the download gives the original content of the encrypted file', function () {
    actingInCompany('manager', $this->company);
    $document = attachDocument(documentEmployee($this->company), '%PDF contrato', 'contrato.pdf');

    expect($this->get(route('document', $document))->streamedContent())->toBe('%PDF contrato');
});

test('a missing file is not found and a changed one is an error, never an empty download', function () {
    actingInCompany('manager', $this->company);
    $document = attachDocument(documentEmployee($this->company), '%PDF contrato', 'contrato.pdf');

    Storage::disk('local')->put($document->filepath, 'otra cosa');
    $this->get(route('document', $document))->assertServerError();

    Storage::disk('local')->delete($document->filepath);
    $this->get(route('document', $document))->assertNotFound();
});

test('a document is deleted with its last owner, not before', function () {
    $employee = documentEmployee($this->company);
    $result = SisatResult::forceCreate(['company_id' => $this->company->id, 'sisat_activity_id' => sisatActivity()->id, 'data' => []]);
    $document = attachDocument($employee, '%PDF compartido', 'compartido.pdf');
    $result->documents()->attach($document);

    $document->removeFrom($employee);
    expect($employee->documents()->exists())->toBeFalse()
        ->and($result->documents()->sole()->is($document))->toBeTrue();

    $document->removeFrom($result);
    $this->assertModelMissing($document);
    Storage::disk('local')->assertExists($document->filepath);
});
