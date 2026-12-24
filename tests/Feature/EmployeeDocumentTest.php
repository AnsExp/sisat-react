<?php

use App\Enums\EmployeeDocumentType;
use App\Http\Services\FemoService;
use App\Models\Company;
use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo('2026-12-24 10:00');
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
    $this->employee = recordEmployee($this->company);
});

function recordEmployee(Company $company): Employee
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

function actingAsRole(string $role): void
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, $role);

    test()->actingAs($user);
}

/**
 * @param  array<string, mixed>  $data
 */
function uploadToRecord(Employee $employee, array $data = [])
{
    return test()->post(route('employees.documents.store', $employee), [
        'type' => 'external_femo',
        'date' => '2026-03-10',
        'document' => UploadedFile::fake()->createWithContent('femo.pdf', "%PDF-1.4\nexterna"),
        ...$data,
    ]);
}

test('a document is saved in the record of the employee with its type and date', function (EmployeeDocumentType $type) {
    actingAsRole('medical');

    uploadToRecord($this->employee, ['type' => $type->value])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('employees.show', $this->employee));

    $document = $this->employee->documents()->sole();

    expect($document->key)->toBe($type->value)
        ->and($document->company_id)->toBe($this->company->id)
        ->and($document->snapshot)->toBe(['date' => '2026-03-10'])
        ->and(read_document($document))->toBe(['filename' => 'femo.pdf', 'content' => "%PDF-1.4\nexterna"]);
})->with(EmployeeDocumentType::cases());

test('an external femo is not an evaluation of ours', function () {
    actingAsRole('medical');
    uploadToRecord($this->employee)->assertSessionHasNoErrors();

    expect(Employee::query()->femoPending()->pluck('id')->all())->toBe([$this->employee->id]);
});

test('the record shows the document with its type, on its own date in the history', function () {
    actingAsRole('medical');
    uploadToRecord($this->employee)->assertSessionHasNoErrors();

    $this->get(route('employees.show', $this->employee))
        ->assertInertia(fn (Assert $page) => $page
            ->has('documentTypes', count(EmployeeDocumentType::cases()))
            ->where('employee.documents.0.type_label', 'FEMO externa')
            ->where('employee.documents.0.date', '2026-03-10')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('timeline.0.title', 'FEMO externa')
                ->where('timeline.0.date', '2026-03-10')));
});

test('who uploads without access to the medical documents only uploads the others', function (string $type, bool $allowed) {
    // No role is in this case today, so the permissions are given by hand.
    Role::findByName('monitor', 'web')->givePermissionTo('read.employees', 'store.employee-documents', 'store.absences');
    actingAsRole('monitor');

    $response = uploadToRecord($this->employee, ['type' => $type]);

    $allowed ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('type');
    expect(Document::count())->toBe($allowed ? 1 : 0);
})->with([
    ['external_femo', false],
    ['medical_exam', false],
    ['other_medical', false],
    ['absence_document', true],
    ['training_certificate', true],
    ['other', true],
]);

test('who cannot open the medical documents does not see their names', function () {
    foreach ([FemoService::EVALUATION_KEY, FemoService::CERTIFICATE_KEY, 'external_femo', 'medical_exam', 'other_medical', 'absence_document', 'other'] as $key) {
        $this->employee->documents()->attach(put_document('x', "{$key}.pdf", $this->company, $key));
    }
    actingAsRole('manager');

    $this->get(route('employees.show', $this->employee))
        ->assertInertia(fn (Assert $page) => $page
            ->where('employee.documents', fn ($documents) => collect($documents)->pluck('key')->sort()->values()->all() === ['femo_certificate', 'other'])
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('timeline', fn ($events) => collect($events)->pluck('documents')->flatten(1)->pluck('filename')->sort()->values()->all() === ['femo_certificate.pdf', 'other.pdf'])));

    foreach (Document::whereIn('key', EmployeeDocumentType::medicalKeys())->get() as $document) {
        $this->get(route('document', $document))->assertNotFound();
    }
});

test('a role without the permission cannot upload', function (string $role) {
    actingAsRole($role);

    uploadToRecord($this->employee, ['type' => 'other'])->assertForbidden();
    expect(Document::count())->toBe(0);
})->with(['manager', 'monitor']);

test('an employee of another company is not found', function () {
    actingAsRole('medical');

    uploadToRecord(recordEmployee(createRoleCompany('Zeta')))->assertNotFound();
    expect(Document::count())->toBe(0);
});

test('the type, the date and the file are validated', function (string $field, mixed $value) {
    actingAsRole('medical');

    uploadToRecord($this->employee, [$field => value($value)])->assertSessionHasErrors($field);
    expect(Document::count())->toBe(0);
})->with([
    'without type' => ['type', ''],
    'a femo of the system' => ['type', 'femo'],
    'future date' => ['date', '2026-12-25'],
    'without date' => ['date', null],
    'without file' => ['document', null],
    'another format' => ['document', fn () => UploadedFile::fake()->create('virus.exe', 10)],
    'too large' => ['document', fn () => UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf')],
]);
