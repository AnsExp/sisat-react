<?php

use App\Enums\CompanyCategory;
use App\Enums\RiskLevel;
use App\Http\Services\AnnualPlanService;
use App\Models\Absence;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Models\VulnerabilityGroup;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->travelTo('2026-12-24 10:00:00');
    $this->company = createRoleCompany('Acme');
});

function planEmployees(Company $company, int $count): void
{
    $start = Employee::count();

    foreach (range(1, $count) as $sequence) {
        Employee::forceCreate([
            'key' => Employee::generateKey(), 'first_name' => 'Zenobia', 'last_name' => 'Quishpe',
            'id_card' => validIdCard($start + $sequence), 'birthday' => '1990-01-01', 'hired_at' => '2020-01-01',
            'company_id' => $company->id,
        ]);
    }
}

function planUser(string $role): User
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, $role);

    return $user;
}

/** The HTML of the plan of the company, before being turned into a PDF. */
function planHtml(Company $company): string
{
    return view('documents.annual-plan', app(AnnualPlanService::class)->build($company, CompanyCategory::fromCompany($company)))->render();
}

test('the category comes from the employees and the risk of the CIIU', function (int $employees, RiskLevel $level, ?CompanyCategory $category) {
    $this->company->ciiu->update(['level' => $level]);
    planEmployees($this->company, $employees);

    expect(CompanyCategory::fromCompany($this->company->fresh()))->toBe($category);
})->with([
    'small, medium risk' => [24, RiskLevel::MEDIUM, CompanyCategory::CATEGORY_I],
    'medium risk' => [25, RiskLevel::MEDIUM, CompanyCategory::CATEGORY_II],
    'high risk with less than 50' => [10, RiskLevel::HIGH, CompanyCategory::CATEGORY_III],
    'low risk with less than 50' => [49, RiskLevel::LOW, null],
    'low risk with 50' => [50, RiskLevel::LOW, CompanyCategory::CATEGORY_III],
    '100 employees' => [100, RiskLevel::LOW, CompanyCategory::CATEGORY_IV],
    '200 employees' => [200, RiskLevel::HIGH, CompanyCategory::CATEGORY_V],
]);

test('from October on the plan is the one of the next year', function (string $today, int $year) {
    $this->travelTo($today);

    expect(AnnualPlanService::year())->toBe($year);
})->with([['2026-09-30', 2026], ['2026-10-01', 2027], ['2027-01-02', 2027]]);

test('the manager and the physician download the plan of their company as a PDF', function (string $role) {
    $this->company->ciiu->update(['level' => RiskLevel::MEDIUM]);
    planEmployees($this->company, 2);

    $response = $this->actingAs(planUser($role))->get(route('info.annual-plan'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload('plan-anual-2027-acme.pdf');

    expect($response->streamedContent())->toStartWith('%PDF');
})->with(['manager', 'medical']);

test('the monitor does not download the plan', function () {
    $this->actingAs(planUser('monitor'))->get(route('info.annual-plan'))->assertForbidden();
});

test('a company without category has no plan', function () {
    planEmployees($this->company, 2);
    $this->actingAs(planUser('manager'));

    $this->get(route('info.annual-plan'))->assertNotFound();
    $this->get(route('info.show'))->assertInertia(fn (Assert $page) => $page
        ->where('annual_plan', ['year' => 2027, 'category' => null]));

    $this->company->ciiu->update(['level' => RiskLevel::MEDIUM]);
    $this->get(route('info.show'))->assertInertia(fn (Assert $page) => $page
        ->where('annual_plan.category', 'Categoría I'));
    $this->get(route('sisat.show'))->assertInertia(fn (Assert $page) => $page
        ->where('annual_plan', ['year' => 2027, 'category' => 'Categoría I']));
});

test('the format of every category renders without any data', function (CompanyCategory $category) {
    planEmployees($this->company, 1);

    $html = view('documents.annual-plan', app(AnnualPlanService::class)->build($this->company, $category))->render();

    expect($html)->toContain($category->label())
        ->and(config("annual_plan.{$category->name}.sections"))->toHaveCount(8);
})->with(CompanyCategory::cases());

test('the plan has the totals of its company only, and names no employee', function () {
    $this->company->ciiu->update(['level' => RiskLevel::MEDIUM]);
    $other = createRoleCompany('Otra');
    planEmployees($this->company, 3);
    planEmployees($other, 5);

    foreach ([[$this->company, 4], [$other, 9]] as [$company, $days]) {
        Absence::forceCreate([
            'employee_id' => $company->employees()->first()->id, 'cause' => 'work_accident',
            'starts_on' => '2026-03-01', 'ends_on' => "2026-03-0{$days}",
        ]);
    }

    $plan = app(AnnualPlanService::class)->build($this->company->fresh(), CompanyCategory::CATEGORY_I);

    expect($plan['workers'])->toBe(3)
        ->and($plan['monthlyHours'])->toBe(2.0)
        ->and($plan['blocks']['accidents']['lost_days'])->toBe(4)
        ->and(planHtml($this->company->fresh()))->not->toContain('Zenobia')->not->toContain('Quishpe');
});

test('health figures of less than three people are not shown', function () {
    $this->company->ciiu->update(['level' => RiskLevel::MEDIUM]);
    planEmployees($this->company, 5);
    $small = VulnerabilityGroup::forceCreate(['slug' => 'small', 'name' => 'Grupo chico', 'description' => '-']);
    $large = VulnerabilityGroup::forceCreate(['slug' => 'large', 'name' => 'Grupo grande', 'description' => '-']);

    foreach ($this->company->employees as $index => $employee) {
        $employee->employeeVulnerability()->create([
            'vulnerability_group_id' => $index < 2 ? $small->id : $large->id, 'valid_from' => '2026-01-01',
        ]);
    }

    $plan = app(AnnualPlanService::class)->build($this->company->fresh(), CompanyCategory::CATEGORY_I);

    expect($plan['blocks']['vulnerable'])->toBe(['Grupo chico' => null, 'Grupo grande' => 3])
        ->and(planHtml($this->company->fresh()))->toContain('Menos de 3');
});
