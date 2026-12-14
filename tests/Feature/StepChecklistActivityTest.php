<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\Position;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\SisatResult;
use App\Models\User;
use App\Models\Workspace;
use App\Modules\ActivityCalculator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    ActivityCalculator::flush();
    Storage::fake('local');
    $this->actingAs(User::factory()->superAdmin()->create());

    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    $this->otherCompany = Company::forceCreate(['name' => 'Zeta', 'slug' => 'zeta', 'ruc' => '0000000000002', 'ciiu_id' => $ciiu->id]);

    $this->module = SisatModule::forceCreate(['name' => 'Análisis de la información', 'slug' => 'information-analysis']);
    $this->activity = SisatActivity::forceCreate([
        'name' => 'Identificación de grupos de exposición similar',
        'slug' => 'exposure-groups-identification',
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
});

/**
 * An item entered in the checklist, with its checked steps.
 *
 * @param  list<string>  $checkedSteps
 */
function createChecklistItem(Company $company, SisatActivity $activity, string $name, array $checkedSteps = []): SisatResult
{
    return SisatResult::forceCreate(['company_id' => $company->id, 'sisat_activity_id' => $activity->id, 'data' => [
        'item' => ['name' => $name],
        'status' => end($checkedSteps) ?: null,
        'stages' => collect($checkedSteps)->mapWithKeys(fn (string $step) => [$step => ['at' => '2026-12-01T10:00:00+00:00', 'user_id' => null]])->all(),
    ]]);
}

function postChecklist(array $payload): TestResponse
{
    return test()->post(route('sisat.result', ['information-analysis', 'exposure-groups-identification']), $payload);
}

test('the board lists the items of the company by name with their checked steps', function () {
    $noise = createChecklistItem($this->company, $this->activity, 'Ruido', ['positions_defined', 'agents_defined', 'workers_assigned', 'validated']);
    $dust = createChecklistItem($this->company, $this->activity, 'Polvo', ['positions_defined']);
    createChecklistItem($this->otherCompany, $this->activity, 'Ajeno');

    $this->get(route('sisat.activity', [$this->module, $this->activity]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sisat/modules/information-analysis/exposure-groups-identification')
            ->has('steps', 4)
            ->where('items_are_entered', true)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('checklist.totals', ['items' => 2, 'steps' => [
                    'positions_defined' => 2, 'agents_defined' => 1, 'workers_assigned' => 1, 'validated' => 1,
                ]])
                ->where('checklist.items.0.id', $dust->id)
                ->where('checklist.items.0.name', 'Polvo')
                ->where('checklist.items.0.stages.positions_defined', '2026-12-01T10:00:00+00:00')
                ->where('checklist.items.0.stages.agents_defined', null)
                ->where('checklist.items.1.id', $noise->id)
                ->where('progress', 0.5)
            )
        );
});

test('an item is added once, whatever its case', function () {
    postChecklist(['step' => 'store', 'name' => ' Ruido '])->assertSessionHasNoErrors();
    postChecklist(['step' => 'store', 'name' => 'RUIDO'])->assertInvalid(['name' => 'Este ítem ya está en la lista.']);

    expect(SisatResult::sole()->data)->toBe(['item' => ['name' => 'Ruido'], 'status' => null, 'stages' => []]);
});

test('steps are checked in order and unchecked from the last one', function () {
    $item = createChecklistItem($this->company, $this->activity, 'Ruido', ['positions_defined']);

    postChecklist(['step' => 'toggle', 'result' => ['id' => $item->id], 'stage' => 'workers_assigned', 'checked' => true])
        ->assertInvalid(['stage' => 'Los pasos se marcan en orden y se desmarcan desde el último.']);
    postChecklist(['step' => 'toggle', 'result' => ['id' => $item->id], 'stage' => 'agents_defined', 'checked' => true])
        ->assertSessionHasNoErrors();

    expect($item->fresh()->data['status'])->toBe('agents_defined');

    postChecklist(['step' => 'toggle', 'result' => ['id' => $item->id], 'stage' => 'positions_defined', 'checked' => false])
        ->assertInvalid(['stage']);
    postChecklist(['step' => 'toggle', 'result' => ['id' => $item->id], 'stage' => 'agents_defined', 'checked' => false])
        ->assertSessionHasNoErrors();

    expect($item->fresh()->data)
        ->status->toBe('positions_defined')
        ->stages->not->toHaveKey('agents_defined');
});

test('an evidence is attached to a step of an item', function () {
    $item = createChecklistItem($this->company, $this->activity, 'Ruido');

    postChecklist([
        'step' => 'evidence',
        'result' => ['id' => $item->id],
        'stage' => 'agents_defined',
        'document' => UploadedFile::fake()->create('acta.pdf', 10),
    ])->assertSessionHasNoErrors();

    expect($item->fresh()->data['evidences'][0])->toMatchArray(['step' => 'agents_defined', 'filename' => 'acta.pdf'])
        ->and($item->documents()->sole()->filename)->toBe('acta.pdf');
});

test('an item is removed from the list', function () {
    $item = createChecklistItem($this->company, $this->activity, 'Ruido');

    postChecklist(['step' => 'delete', 'result' => ['id' => $item->id]])->assertSessionHasNoErrors();

    $this->assertModelMissing($item);
});

test('the items of another company can not be changed', function (array $payload) {
    $foreignItem = createChecklistItem($this->otherCompany, $this->activity, 'Ajeno');

    postChecklist([...$payload, 'result' => ['id' => $foreignItem->id]])->assertInvalid(['result.id']);

    expect($foreignItem->fresh()->data['status'])->toBeNull();
})->with([
    'checking a step' => [['step' => 'toggle', 'stage' => 'positions_defined', 'checked' => true]],
    'deleting it' => [['step' => 'delete']],
]);

test('the positions of the company are listed by workspace and get their record', function () {
    $activity = SisatActivity::forceCreate([
        'name' => 'Línea base de peligros',
        'slug' => 'work-hazard-baseline',
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
    $production = Workspace::forceCreate(['name' => 'Producción', 'company_id' => $this->company->id]);
    $administration = Workspace::forceCreate(['name' => 'Administración', 'company_id' => $this->company->id]);
    $operator = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $production->id]);
    $accountant = Position::forceCreate(['name' => 'Contador', 'workspace_id' => $administration->id]);

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('items_are_entered', false)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('checklist.items', 2)
                ->where('checklist.items.0.name', 'Contador')
                ->where('checklist.items.0.group', 'Administración')
                ->where('checklist.items.1.name', 'Operario')
                ->where('checklist.items.1.group', 'Producción')
                ->where('checklist.totals.items', 2)
            )
        );

    expect($activity->results()->get()->pluck('data.position.id')->sort()->values()->all())
        ->toBe(collect([$operator->id, $accountant->id])->sort()->values()->all());

    $this->post(route('sisat.result', [$this->module, $activity]), [
        'step' => 'delete',
        'result' => ['id' => $activity->results()->first()->id],
    ])->assertInvalid(['step']);
});

test('the exposure agents analysis lists the GES of the exposure groups identification', function () {
    $activity = SisatActivity::forceCreate([
        'name' => 'Análisis de agentes',
        'slug' => 'exposure-agents-analysis',
        'sisat_module_id' => $this->module->id,
        'responsable' => WorkStaff::SECURITY_MONITOR,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
    $noise = createChecklistItem($this->company, $this->activity, 'Ruido');
    createChecklistItem($this->otherCompany, $this->activity, 'Ajeno');

    $this->get(route('sisat.activity', [$this->module, $activity]))
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('checklist.items', 1)
                ->where('checklist.items.0.name', 'Ruido')
            )
        );

    expect($activity->results()->sole()->data['ges']['id'])->toBe($noise->id);
});
