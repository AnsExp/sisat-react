<?php

use App\Enums\HazardConsequence;
use App\Enums\HazardRiskLevel;
use App\Enums\Probability;
use App\Models\Company;
use App\Models\Hazard;
use App\Models\Position;
use App\Models\RiskMatrix;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->company = createRoleCompany('Acme');
});

/**
 * A user with the role in the company of the test.
 */
function riskMatrixUser(string $role): User
{
    $user = User::factory()->create();
    assignCompanyRole($user, test()->company, $role);

    return $user;
}

function createRiskMatrix(Company $company, string $version, string $evaluatedOn): RiskMatrix
{
    return RiskMatrix::forceCreate([
        'company_id' => $company->id,
        'version' => $version,
        'evaluated_on' => $evaluatedOn,
    ]);
}

/**
 * The fields of a valid hazard, with the given ones replaced.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function hazardPayload(array $overrides = []): array
{
    return [
        'process' => 'Corte de madera',
        'hazard_type' => 'mechanical',
        'risk_factor' => 'Atrapamiento',
        'description' => 'Contacto con la sierra circular.',
        'exposed_workers' => 3,
        'probability' => 'medium',
        'consequence' => 'extremely_harmful',
        'controls' => [
            ['type' => 'engineering', 'description' => 'Guarda de la sierra'],
            ['type' => 'ppe', 'description' => 'Guantes anticorte'],
        ],
        'responsible' => 'Jefe de planta',
        'target_date' => '2027-03-01',
        'status' => 'pending',
        ...$overrides,
    ];
}

function createHazard(RiskMatrix $matrix, array $overrides = []): Hazard
{
    return $matrix->hazards()->create(hazardPayload($overrides));
}

test('the risk level follows the INSHT table', function (Probability $probability, HazardConsequence $consequence, HazardRiskLevel $level) {
    expect(HazardRiskLevel::assess($probability, $consequence))->toBe($level);
})->with([
    [Probability::LOW, HazardConsequence::SLIGHTLY_HARMFUL, HazardRiskLevel::TRIVIAL],
    [Probability::LOW, HazardConsequence::HARMFUL, HazardRiskLevel::TOLERABLE],
    [Probability::LOW, HazardConsequence::EXTREMELY_HARMFUL, HazardRiskLevel::MODERATE],
    [Probability::MEDIUM, HazardConsequence::SLIGHTLY_HARMFUL, HazardRiskLevel::TOLERABLE],
    [Probability::MEDIUM, HazardConsequence::HARMFUL, HazardRiskLevel::MODERATE],
    [Probability::MEDIUM, HazardConsequence::EXTREMELY_HARMFUL, HazardRiskLevel::IMPORTANT],
    [Probability::HIGH, HazardConsequence::SLIGHTLY_HARMFUL, HazardRiskLevel::MODERATE],
    [Probability::HIGH, HazardConsequence::HARMFUL, HazardRiskLevel::IMPORTANT],
    [Probability::HIGH, HazardConsequence::EXTREMELY_HARMFUL, HazardRiskLevel::INTOLERABLE],
]);

test('each role opens the risk matrices as its permissions allow', function (string $role, int $status) {
    $this->actingAs(riskMatrixUser($role))
        ->get(route('risk-matrices.index'))
        ->assertStatus($status);
})->with([
    'manager reads' => ['manager', 200],
    'monitor reads' => ['monitor', 200],
    'medical can not' => ['medical', 403],
]);

test('only the monitor creates versions among the company roles', function () {
    $this->actingAs(riskMatrixUser('manager'))
        ->post(route('risk-matrices.store'), ['version' => '1.0', 'evaluated_on' => '2026-03-11'])
        ->assertForbidden();

    expect(RiskMatrix::count())->toBe(0);
});

test('the versions are listed the latest first with their hazards by level', function () {
    $old = createRiskMatrix($this->company, '1.0', '2025-03-11');
    $latest = createRiskMatrix($this->company, '2.0', '2026-03-11');
    createHazard($latest, ['probability' => 'high', 'consequence' => 'extremely_harmful']);
    createHazard($latest, ['probability' => 'low', 'consequence' => 'slightly_harmful']);
    createHazard($old, ['probability' => 'low', 'consequence' => 'slightly_harmful']);
    createRiskMatrix(createRoleCompany('Otra'), '9.0', '2026-06-01');

    $this->actingAs(riskMatrixUser('manager'))
        ->get(route('risk-matrices.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('risk_matrices/index')
            ->has('matrices', 2)
            ->where('matrices.0.version', '2.0')
            ->where('matrices.0.is_latest', true)
            ->where('matrices.0.hazards_count', 2)
            ->where('matrices.0.levels.intolerable', 1)
            ->where('matrices.0.levels.trivial', 1)
            ->where('matrices.0.levels.moderate', 0)
            ->where('matrices.1.version', '1.0')
            ->where('matrices.1.is_latest', false));
});

test('a new version can start with a copy of the hazards of the latest one', function () {
    $previous = createRiskMatrix($this->company, '1.0', '2025-03-11');
    createHazard($previous);
    createHazard($previous, ['risk_factor' => 'Ruido', 'hazard_type' => 'physical']);

    $this->actingAs(riskMatrixUser('monitor'))
        ->post(route('risk-matrices.store'), [
            'version' => '2.0',
            'evaluated_on' => '2026-03-11',
            'review_on' => '2027-03-11',
            'copy_hazards' => true,
        ])
        ->assertRedirect();

    $matrix = RiskMatrix::where('version', '2.0')->sole();

    expect($matrix->company_id)->toBe($this->company->id)
        ->and($matrix->hazards()->pluck('risk_factor')->sort()->values()->all())->toBe(['Atrapamiento', 'Ruido'])
        ->and($previous->hazards()->count())->toBe(2)
        ->and(Hazard::count())->toBe(4);
});

test('the version is unique in the company and the review comes after the evaluation', function () {
    createRiskMatrix($this->company, '1.0', '2025-03-11');
    createRiskMatrix(createRoleCompany('Otra'), '2.0', '2025-03-11');

    $this->actingAs(riskMatrixUser('monitor'))
        ->post(route('risk-matrices.store'), ['version' => '1.0', 'evaluated_on' => '2026-03-11', 'review_on' => '2026-01-01'])
        ->assertSessionHasErrors(['version', 'review_on']);

    $this->post(route('risk-matrices.store'), ['version' => '2.0', 'evaluated_on' => '2026-03-11'])
        ->assertSessionHasNoErrors();
});

test('a hazard is stored with the risk level computed by the server', function () {
    $matrix = createRiskMatrix($this->company, '1.0', '2026-03-11');
    $workspace = Workspace::forceCreate(['name' => 'Aserradero', 'company_id' => $this->company->id]);
    $position = Position::forceCreate(['name' => 'Operario', 'workspace_id' => $workspace->id]);

    $this->actingAs(riskMatrixUser('monitor'))
        ->post(route('risk-matrices.hazards.store', $matrix), hazardPayload([
            'workspace_id' => $workspace->id,
            'position_id' => $position->id,
            'risk_level' => 'trivial',
        ]))
        ->assertRedirect(route('risk-matrices.show', $matrix));

    $hazard = Hazard::sole();

    expect($hazard->risk_level)->toBe(HazardRiskLevel::IMPORTANT)
        ->and($hazard->position_id)->toBe($position->id)
        ->and($hazard->controls)->toHaveCount(2);
});

test('changing the probability or the consequence recomputes the level', function () {
    $matrix = createRiskMatrix($this->company, '1.0', '2026-03-11');
    $hazard = createHazard($matrix);

    $this->actingAs(riskMatrixUser('monitor'))
        ->put(route('risk-matrices.hazards.update', [$matrix, $hazard]), hazardPayload([
            'probability' => 'low',
            'consequence' => 'harmful',
            'controls' => [],
            'status' => 'controlled',
        ]))
        ->assertRedirect();

    $hazard->refresh();

    expect($hazard->risk_level)->toBe(HazardRiskLevel::TOLERABLE)
        ->and($hazard->controls)->toBeNull()
        ->and($hazard->status->value)->toBe('controlled');
});

test('the area must be of the company and the position of that area', function () {
    $matrix = createRiskMatrix($this->company, '1.0', '2026-03-11');
    $other = Workspace::forceCreate(['name' => 'Ajena', 'company_id' => createRoleCompany('Otra')->id]);
    $workspace = Workspace::forceCreate(['name' => 'Bodega', 'company_id' => $this->company->id]);
    $otherPosition = Position::forceCreate(['name' => 'Chofer', 'workspace_id' => $other->id]);

    $this->actingAs(riskMatrixUser('monitor'))
        ->post(route('risk-matrices.hazards.store', $matrix), hazardPayload(['workspace_id' => $other->id]))
        ->assertSessionHasErrors('workspace_id');

    $this->post(route('risk-matrices.hazards.store', $matrix), hazardPayload([
        'workspace_id' => $workspace->id,
        'position_id' => $otherPosition->id,
    ]))->assertSessionHasErrors('position_id');

    $this->post(route('risk-matrices.hazards.store', $matrix), hazardPayload(['position_id' => $otherPosition->id]))
        ->assertSessionHasErrors('position_id');

    expect(Hazard::count())->toBe(0);
});

test('only the latest version can be changed', function () {
    $old = createRiskMatrix($this->company, '1.0', '2025-03-11');
    $hazard = createHazard($old);
    createRiskMatrix($this->company, '2.0', '2026-03-11');
    $this->actingAs(riskMatrixUser('monitor'));

    $this->post(route('risk-matrices.hazards.store', $old), hazardPayload())->assertForbidden();
    $this->put(route('risk-matrices.hazards.update', [$old, $hazard]), hazardPayload(['probability' => 'low']))->assertForbidden();
    $this->delete(route('risk-matrices.hazards.destroy', [$old, $hazard]))->assertForbidden();
    $this->put(route('risk-matrices.update', $old), ['version' => '1.1', 'evaluated_on' => '2025-03-11'])->assertForbidden();

    expect($old->hazards()->count())->toBe(1)
        ->and($old->fresh()->version)->toBe('1.0');
});

test('a hazard is deleted from the latest version', function () {
    $matrix = createRiskMatrix($this->company, '1.0', '2026-03-11');
    $hazard = createHazard($matrix);

    $this->actingAs(riskMatrixUser('monitor'))
        ->delete(route('risk-matrices.hazards.destroy', [$matrix, $hazard]))
        ->assertRedirect(route('risk-matrices.show', $matrix));

    expect(Hazard::count())->toBe(0);
});

test('the matrix of another company does not exist for the user', function () {
    $foreign = createRiskMatrix(createRoleCompany('Otra'), '1.0', '2026-03-11');
    $hazard = createHazard($foreign);
    $this->actingAs(riskMatrixUser('monitor'));

    $this->get(route('risk-matrices.show', $foreign))->assertNotFound();
    $this->post(route('risk-matrices.hazards.store', $foreign), hazardPayload())->assertNotFound();
    $this->delete(route('risk-matrices.hazards.destroy', [$foreign, $hazard]))->assertNotFound();

    expect($foreign->hazards()->count())->toBe(1);
});

test('a hazard of another version is not found under this one', function () {
    $matrix = createRiskMatrix($this->company, '2.0', '2026-03-11');
    $other = createHazard(createRiskMatrix($this->company, '1.0', '2025-03-11'));

    $this->actingAs(riskMatrixUser('monitor'))
        ->delete(route('risk-matrices.hazards.destroy', [$matrix, $other]))
        ->assertNotFound();
});

test('the matrix shows its hazards the highest risk first, with the areas of the company', function () {
    $matrix = createRiskMatrix($this->company, '1.0', '2026-03-11');
    createHazard($matrix, ['risk_factor' => 'Bajo', 'probability' => 'low', 'consequence' => 'slightly_harmful']);
    createHazard($matrix, ['risk_factor' => 'Alto', 'probability' => 'high', 'consequence' => 'extremely_harmful']);
    $workspace = Workspace::forceCreate(['name' => 'Bodega', 'company_id' => $this->company->id]);
    Position::forceCreate(['name' => 'Estibador', 'workspace_id' => $workspace->id]);
    Workspace::forceCreate(['name' => 'Ajena', 'company_id' => createRoleCompany('Otra')->id]);

    $this->actingAs(riskMatrixUser('manager'))
        ->get(route('risk-matrices.show', $matrix))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('risk_matrices/show')
            ->where('matrix.is_latest', true)
            ->has('matrix.hazards', 2)
            ->where('matrix.hazards.0.risk_factor', 'Alto')
            ->where('matrix.hazards.0.risk_level', 'intolerable')
            ->where('matrix.hazards.0.controls.0.type_label', 'Controles de ingeniería')
            ->where('matrix.hazards.1.risk_factor', 'Bajo')
            ->has('workspaces', 1)
            ->where('workspaces.0.positions.0.name', 'Estibador')
            ->has('options.levels', 5));
});
