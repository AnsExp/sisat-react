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
 * Stores the file and attaches it to the owner, as store_document() does.
 */
function attachDocument(Model $owner, string $content, string $filename, ?string $key = null): Document
{
    $sha256 = hash('sha256', $content);
    Storage::disk('local')->put("{$sha256}.pdf", $content);

    return $owner->documents()->create([
        'key' => $key,
        'filename' => $filename,
        'filepath' => "{$sha256}.pdf",
        'sha256' => $sha256,
    ]);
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

    $this->get(route('document', $document->sha256))
        ->assertOk()
        ->assertDownload('contrato.pdf');
});

test('a document of another company is not found', function () {
    actingInCompany('manager', $this->company);
    $document = attachDocument(documentEmployee($this->otherCompany), '%PDF contrato', 'contrato.pdf');

    $this->get(route('document', $document->sha256))->assertNotFound();
});

test('a file shared with another company is downloaded with the name of the current company', function () {
    actingInCompany('manager', $this->company);
    attachDocument(documentEmployee($this->otherCompany), '%PDF procedimiento', 'de-zeta.pdf');
    $document = attachDocument(documentEmployee($this->company), '%PDF procedimiento', 'de-acme.pdf');

    $this->get(route('document', $document->sha256))
        ->assertOk()
        ->assertDownload('de-acme.pdf');
});

test('a document of a sisat result of the company is downloaded', function () {
    actingInCompany('monitor', $this->company);
    $result = SisatResult::forceCreate(['company_id' => $this->company->id, 'sisat_activity_id' => sisatActivity()->id, 'data' => []]);
    $document = attachDocument($result, '%PDF evidencia', 'evidencia.pdf');

    $this->get(route('document', $document->sha256))->assertOk();
});

test('a sisat format is downloaded by every company', function () {
    actingInCompany('monitor', $this->otherCompany);
    $document = attachDocument(sisatActivity(), '%PDF formato', 'formato.pdf');

    $this->get(route('document', $document->sha256))->assertOk();
});

test('the certificate of an absence reaches the company through the employee', function () {
    actingInCompany('medical', $this->company);
    $absence = documentEmployee($this->company)->absence()->create([
        'starts_on' => '2026-12-01',
        'ends_on' => '2026-12-02',
        'cause' => AbsenceCause::COMMON_ILLNESS,
    ]);
    $document = attachDocument($absence, '%PDF certificado', 'certificado.pdf', 'absence_document');

    $this->get(route('document', $document->sha256))->assertOk();
});

test('a medical document needs the medical documents permission', function (string $role, int $status) {
    actingInCompany($role, $this->company);
    $document = attachDocument(documentEmployee($this->company), '%PDF femo', 'femo.pdf', FemoService::EVALUATION_KEY);

    $this->get(route('document', $document->sha256))->assertStatus($status);
})->with([
    'medical' => ['medical', 200],
    'manager' => ['manager', 404],
]);

test('an unknown sha256 is not found', function () {
    actingInCompany('manager', $this->company);

    $this->get(route('document', str_repeat('a', 64)))->assertNotFound();
});
