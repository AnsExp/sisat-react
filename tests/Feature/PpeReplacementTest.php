<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use App\Modules\ActivityCalculator;
use App\Support\PpeReplacement;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    $this->travelTo('2026-12-16 12:00');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);

    $this->module = SisatModule::forceCreate(['name' => 'Análisis de la información', 'slug' => 'information-analysis']);
    $this->activity = SisatActivity::forceCreate([
        'name' => 'Evaluación de la eficacia de EPP',
        'slug' => PpeReplacement::ACTIVITY,
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
});

/**
 * A PPE of the company, with its replacement and deliveries.
 *
 * @param  list<string>  $deliveries
 */
function createPpe(Company $company, SisatActivity $activity, string $name, ?int $months = null, array $deliveries = [], ?string $deliveredAt = null): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'item' => ['name' => $name, 'replacement_months' => $months],
        'status' => $deliveredAt ? 'delivered' : null,
        'stages' => $deliveredAt ? [
            'required' => ['at' => $deliveredAt, 'user_id' => null],
            'evaluated' => ['at' => $deliveredAt, 'user_id' => null],
            'delivered' => ['at' => $deliveredAt, 'user_id' => null],
        ] : [],
        'deliveries' => array_map(fn (string $date) => ['date' => $date, 'user_id' => null], $deliveries),
    ]]);
}

function postPpe(array $payload): TestResponse
{
    return test()->post(route('sisat.result', ['information-analysis', PpeReplacement::ACTIVITY]), $payload);
}

test('the replacement is due the months of useful life after the last delivery', function () {
    $gloves = createPpe($this->company, $this->activity, 'Guantes', 6, ['2026-01-10', '2026-03-31']);

    expect((new PpeReplacement($gloves))->dueDate()->toDateString())->toBe('2026-09-30')
        ->and((new PpeReplacement($gloves))->isOverdue())->toBeTrue();
});

test('without registered deliveries the day the delivered step was checked counts as the first', function () {
    $helmet = createPpe($this->company, $this->activity, 'Casco', 12, deliveredAt: '2026-02-01T10:00:00+00:00');

    expect((new PpeReplacement($helmet))->lastDelivery()->toDateString())->toBe('2026-02-01')
        ->and((new PpeReplacement($helmet))->dueDate()->toDateString())->toBe('2027-02-01');
});

test('an item without useful life or without a delivery has no due date', function () {
    expect((new PpeReplacement(createPpe($this->company, $this->activity, 'Guardas', null, ['2026-01-10']))))->dueDate()->toBeNull()
        ->and((new PpeReplacement(createPpe($this->company, $this->activity, 'Botas', 6)))->dueDate())->toBeNull();
});

test('the useful life is set and cleared', function () {
    $gloves = createPpe($this->company, $this->activity, 'Guantes');

    postPpe(['step' => 'replacement', 'result' => ['id' => $gloves->id], 'replacement_months' => 6])->assertSessionHasNoErrors();
    expect($gloves->fresh()->data['item']['replacement_months'])->toBe(6);

    postPpe(['step' => 'replacement', 'result' => ['id' => $gloves->id], 'replacement_months' => null])->assertSessionHasNoErrors();
    expect($gloves->fresh()->data['item']['replacement_months'])->toBeNull()
        ->and($gloves->fresh()->data['item']['name'])->toBe('Guantes');

    postPpe(['step' => 'replacement', 'result' => ['id' => $gloves->id], 'replacement_months' => 0])->assertSessionHasErrors('replacement_months');
});

test('a delivery is registered and can not be in the future', function () {
    $gloves = createPpe($this->company, $this->activity, 'Guantes', 6);

    postPpe(['step' => 'deliver', 'result' => ['id' => $gloves->id], 'date' => '2026-12-01'])->assertSessionHasNoErrors();
    postPpe(['step' => 'deliver', 'result' => ['id' => $gloves->id], 'date' => '2026-12-20'])->assertSessionHasErrors('date');

    expect((new PpeReplacement($gloves->fresh()))->deliveries())->toHaveCount(1)
        ->and((new PpeReplacement($gloves->fresh()))->dueDate()->toDateString())->toBe('2027-06-01');
});

test('the replacement of an item of another company can not be changed', function () {
    $foreign = createPpe($this->otherCompany, $this->activity, 'Ajeno');

    postPpe(['step' => 'deliver', 'result' => ['id' => $foreign->id], 'date' => '2026-12-01'])->assertSessionHasErrors('result.id');
    postPpe(['step' => 'replacement', 'result' => ['id' => $foreign->id], 'replacement_months' => 3])->assertSessionHasErrors('result.id');
});

test('the board sends the replacement of each item', function () {
    createPpe($this->company, $this->activity, 'Guantes', 6, ['2026-03-31', '2026-01-10']);

    $this->withSession(['current_company_id' => $this->company->id])
        ->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('checklist.items.0.replacement', [
                'months' => 6,
                'last_delivery' => '2026-03-31',
                'due' => '2026-09-30',
                'deliveries' => ['2026-03-31', '2026-01-10'],
            ])
        ));
});

test('the dashboard lists the replacements overdue or due in thirty days', function () {
    $gloves = createPpe($this->company, $this->activity, 'Guantes', 6, ['2026-03-31']);
    createPpe($this->company, $this->activity, 'Mascarilla', 1, ['2026-12-10']);
    createPpe($this->company, $this->activity, 'Casco', 12, ['2026-06-01']);
    createPpe($this->company, $this->activity, 'Guardas', null, ['2025-01-01']);
    createPpe($this->otherCompany, $this->activity, 'Ajeno', 1, ['2025-01-01']);

    $this->withSession(['current_company_id' => $this->company->id])
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('stats.pending.totals.ppe', 2)
            ->where('stats.pending.ppe_days', 30)
            ->where('stats.pending.items', fn ($items) => collect($items)->where('kind', 'ppe')->pluck('due')->values()->all() === ['2026-09-30', '2027-01-10'])
            ->where('stats.pending.items.0', [
                'kind' => 'ppe',
                'key' => "ppe-{$gloves->id}",
                'title' => 'Reposición de Guantes',
                'detail' => 'Se repone cada 6 meses',
                'due' => '2026-09-30',
                'date' => null,
                'employee_key' => null,
                'module_slug' => 'information-analysis',
                'activity_slug' => PpeReplacement::ACTIVITY,
            ])
        ));
});
