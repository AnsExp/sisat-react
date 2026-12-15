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
use App\Modules\ModuleChecker;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    ModuleChecker::flush();
    Carbon::setTestNow('2026-06-15 10:00:00');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);
    $this->module = SisatModule::forceCreate(['name' => 'Acciones preventivas', 'slug' => 'preventive-actions']);

    [$this->controls, $this->plans] = array_map(fn (string $slug) => SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]), ['hierarchy-risk-controls', 'safety-plans']);
});

afterEach(fn () => Carbon::setTestNow());

function createControlMeasure(Company $company, SisatActivity $activity, string $hierarchy, string $due, ?string $implementedAt = null): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'measure' => ['hazard' => 'Ruido', 'level' => 'important', 'hierarchy' => $hierarchy, 'measure' => "Medida {$hierarchy}", 'owner' => 'Ana', 'due' => $due],
        'state' => $implementedAt ? 'implemented' : 'planned',
        'states' => $implementedAt ? ['implemented' => ['at' => $implementedAt, 'user_id' => null]] : [],
    ]]);
}

test('the control plan lists the measures by hierarchy with their indicators', function () {
    createControlMeasure($this->company, $this->controls, 'ppe', '2026-05-31', '2026-06-02T10:00:00+00:00');
    createControlMeasure($this->company, $this->controls, 'elimination', '2026-05-31', '2026-05-31T10:00:00+00:00');
    createControlMeasure($this->company, $this->controls, 'engineering', '2026-06-14');
    createControlMeasure($this->company, $this->controls, 'substitution', '2026-12-31');
    createControlMeasure($this->otherCompany, $this->controls, 'ppe', '2026-01-01');

    $this->get(route('sisat.activity', [$this->module, $this->controls]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/preventive-actions/hierarchy-risk-controls')
            ->has('options.hierarchy', 5)
            ->where('options.hierarchy.0', ['value' => 'elimination', 'label' => 'Eliminación'])
            ->where('suggestions.hazards.0', 'Ruido en prensas (95 dB)')
            ->where('suggestions.measures.0', 'Encapsulado acústico de prensas')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('plan.items', 4)
                ->where('plan.items.0.hierarchy', 'elimination')
                ->where('plan.items.0.is_overdue', false)
                ->where('plan.items.1.hierarchy', 'substitution')
                ->where('plan.items.1.is_overdue', false)
                ->where('plan.items.2.hierarchy', 'engineering')
                ->where('plan.items.2.is_overdue', true)
                ->where('plan.items.3.hierarchy', 'ppe')
                ->where('plan.by_hierarchy', ['elimination' => 1, 'substitution' => 1, 'engineering' => 1, 'administrative' => 0, 'ppe' => 1])
                ->where('plan.totals', ['measures' => 4, 'implemented' => 2, 'upper' => 1, 'due' => 3, 'on_time' => 1])
                ->where('progress', 0.5)
            )
        );
});

test('a measure is added, changes its state and is removed', function () {
    $url = route('sisat.result', [$this->module, $this->controls]);

    $this->post($url, [
        'step' => 'store', 'hazard' => ' Ruido ', 'level' => 'important', 'hierarchy' => 'engineering',
        'measure' => 'Encapsulado', 'owner' => 'Ana', 'due' => '2026-12-31',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $record = SisatResult::sole();
    expect($record->company_id)->toBe($this->company->id)
        ->and($record->data['state'])->toBe('planned')
        ->and($record->data['measure']['hazard'])->toBe('Ruido');

    $change = ['step' => 'state', 'result' => ['id' => $record->id], 'state' => 'implemented'];
    $this->post($url, $change)->assertRedirect()->assertSessionHasNoErrors();
    $reachedAt = $record->fresh()->data['states']['implemented']['at'];

    // Sending the same state again keeps the date it was reached.
    Carbon::setTestNow('2026-07-01 10:00:00');
    $this->post($url, $change)->assertRedirect()->assertSessionHasNoErrors();
    expect($record->fresh()->data['state'])->toBe('implemented')
        ->and($record->fresh()->data['states']['implemented']['at'])->toBe($reachedAt);

    $this->post($url, ['step' => 'delete', 'result' => ['id' => $record->id]])->assertRedirect()->assertSessionHasNoErrors();
    $this->assertModelMissing($record);
});

test('a measure needs valid data', function (array $payload, string $field) {
    $this->post(route('sisat.result', [$this->module, $this->controls]), [
        'step' => 'store', 'hazard' => 'Ruido', 'level' => 'important', 'hierarchy' => 'engineering',
        'measure' => 'Encapsulado', 'owner' => 'Ana', 'due' => '2026-12-31',
        ...$payload,
    ])->assertInvalid([$field]);

    expect(SisatResult::count())->toBe(0);
})->with([
    'without hazard' => [['hazard' => ''], 'hazard'],
    'unknown level' => [['level' => 'low'], 'level'],
    'unknown hierarchy' => [['hierarchy' => 'luck'], 'hierarchy'],
    'invalid deadline' => [['due' => '31/12/2026'], 'due'],
]);

test('a measure of another company can not be changed', function (array $payload) {
    $foreign = createControlMeasure($this->otherCompany, $this->controls, 'ppe', '2026-12-31');

    $this->post(route('sisat.result', [$this->module, $this->controls]), [...$payload, 'result' => ['id' => $foreign->id]])
        ->assertInvalid(['result.id' => 'La medida no existe.']);

    expect($foreign->fresh()->data['state'])->toBe('planned');
})->with([
    'state' => [['step' => 'state', 'state' => 'implemented']],
    'delete' => [['step' => 'delete']],
]);

test('a significant risk is added to the safety plans and completes its steps', function () {
    $url = route('sisat.result', [$this->module, $this->plans]);

    $this->post($url, ['step' => 'store', 'name' => 'Trabajo en altura'])->assertRedirect()->assertSessionHasNoErrors();
    $record = SisatResult::sole();

    $this->post($url, ['step' => 'toggle', 'result' => ['id' => $record->id], 'stage' => 'current', 'checked' => true])
        ->assertInvalid(['stage']);

    foreach (['plan', 'work_permit', 'socialized', 'current'] as $stage) {
        $this->post($url, ['step' => 'toggle', 'result' => ['id' => $record->id], 'stage' => $stage, 'checked' => true])
            ->assertRedirect()->assertSessionHasNoErrors();
    }

    $this->get(route('sisat.activity', [$this->module, $this->plans]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/preventive-actions/safety-plans')
            ->where('items_are_entered', true)
            ->has('steps', 4)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('checklist.items.0.name', 'Trabajo en altura')
                ->where('progress', fn ($progress) => (float) $progress === 1.0)
            )
        );
});

test('the sisat page shows the progress of the module activities', function () {
    createControlMeasure($this->company, $this->controls, 'ppe', '2026-05-31', '2026-05-30T10:00:00+00:00');

    $this->get(route('sisat.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/show')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('compliance.modules.0.slug', 'preventive-actions')
                ->where('compliance.modules.0.progress', fn ($progress) => (float) $progress === 50.0)
                ->has('compliance.modules.0.activities', 2)
            )
        );
});
