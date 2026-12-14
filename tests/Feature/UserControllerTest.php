<?php

use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Creates a company, which every signed-in user needs to open the app.
 */
function createUsersTestCompany(): Company
{
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    return Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
}

beforeEach(function () {
    $this->company = createUsersTestCompany();
    $this->admin = User::factory()->superAdmin()->create(['name' => 'Admin']);
});

test('guests are redirected to the login page', function () {
    $this->get(route('users.index'))->assertRedirect(route('login'));
});

test('only super admins can manage users', function () {
    $manager = User::factory()->create();
    assignCompanyRole($manager, $this->company, 'manager');
    $this->actingAs($manager);

    $this->get(route('users.index'))->assertForbidden();
    $this->post(route('users.store'), ['name' => 'Otro'])->assertForbidden();
    $this->put(route('users.update', $this->admin->email), ['name' => 'Otro'])->assertForbidden();
    $this->delete(route('users.destroy', $this->admin->email))->assertForbidden();

    expect(User::count())->toBe(2);
});

test('users are listed by name and paginated', function () {
    config(['app.page_limit' => 2]);
    User::factory()->create(['name' => 'Carla']);
    User::factory()->create(['name' => 'Beto']);

    $this->actingAs($this->admin)
        ->get(route('users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->missing('data')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('data.data', 2)
                ->where('data.data.0.name', 'Admin')
                ->where('data.data.0.is_super_admin', true)
                ->where('data.data.1.name', 'Beto')
                ->missing('data.data.0.password')
                ->where('data.meta.total', 3)
            )
        );
});

test('a super admin creates a verified user', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), [
            'name' => 'Ana',
            'email' => 'ana@sisat.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'companies' => [['id' => $this->company->id, 'roles' => ['manager', 'medical']]],
        ])
        ->assertRedirect(route('users.index'))
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'ana@sisat.test')->sole();

    expect($user->name)->toBe('Ana')
        ->and(Hash::check('secreta123', $user->password))->toBeTrue()
        ->and($user->isSuperAdmin())->toBeFalse()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->isManager($this->company))->toBeTrue()
        ->and($user->isMedical($this->company))->toBeTrue()
        ->and($user->isMonitor($this->company))->toBeFalse();
});

test('a user requires valid data', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), [
            'name' => '',
            'email' => $this->admin->email,
            'password' => 'secreta123',
            'password_confirmation' => 'otra',
            'is_super_admin' => 'quizas',
        ])
        ->assertSessionHasErrors(['name', 'email', 'password', 'is_super_admin', 'companies']);

    expect(User::count())->toBe(1);
});

test('a user is updated and keeps the password when none is given', function () {
    $user = User::factory()->create(['email' => 'ana@sisat.test', 'password' => 'secreta123']);
    assignCompanyRole($user, $this->company, 'monitor');

    $this->actingAs($this->admin)
        ->put(route('users.update', $user->email), [
            'name' => 'Ana María',
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
            'is_super_admin' => '1',
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Ana María')
        ->and($user->isSuperAdmin())->toBeTrue()
        ->and($user->companyRoles()->exists())->toBeFalse()
        ->and(Hash::check('secreta123', $user->password))->toBeTrue();

    $this->put(route('users.update', $user->email), [
        'name' => 'Ana María',
        'email' => 'ana.maria@sisat.test',
        'password' => 'nueva1234',
        'password_confirmation' => 'nueva1234',
        'companies' => [['id' => $this->company->id, 'roles' => ['monitor']]],
    ])->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('ana.maria@sisat.test')
        ->and($user->isSuperAdmin())->toBeFalse()
        ->and(Hash::check('nueva1234', $user->password))->toBeTrue();
});

test('a super admin cannot take away their own super admin access', function () {
    $this->actingAs($this->admin)
        ->put(route('users.update', $this->admin->email), [
            'name' => 'Admin',
            'email' => $this->admin->email,
        ])
        ->assertSessionHasErrors('is_super_admin');

    expect($this->admin->refresh()->isSuperAdmin())->toBeTrue();
});

test('a user is deleted with their roles in every company', function () {
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, 'monitor');

    $this->actingAs($this->admin)
        ->delete(route('users.destroy', $user->email))
        ->assertRedirect(route('users.index'));

    expect(User::find($user->id))->toBeNull()
        ->and(DB::table('model_has_roles')->where('model_id', $user->id)->exists())->toBeFalse();
});

test('a super admin cannot delete their own user', function () {
    $this->actingAs($this->admin)
        ->delete(route('users.destroy', $this->admin->email))
        ->assertSessionHasErrors('user');

    expect(User::find($this->admin->id))->not->toBeNull();
});

test('the users come with their roles in each company', function () {
    $beta = Company::forceCreate(['name' => 'Beta', 'slug' => 'beta', 'ruc' => '0000000000002', 'ciiu_id' => $this->company->ciiu_id]);
    $user = User::factory()->create(['name' => 'Beto']);
    assignCompanyRole($user, $this->company, 'monitor');
    assignCompanyRole($user, $this->company, 'manager');
    assignCompanyRole($user, $beta, 'medical');

    $this->actingAs($this->admin)
        ->get(route('users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('companies.0.name', 'Acme')
            ->where('companies.1.name', 'Beta')
            ->where('roles.0', ['value' => 'manager', 'label' => 'Gerente'])
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('data.data.0.company_roles', [])
                ->where('data.data.1.company_roles', [
                    ['company_id' => $this->company->id, 'roles' => ['manager', 'monitor']],
                    ['company_id' => $beta->id, 'roles' => ['medical']],
                ])
            )
        );
});

test('editing a user replaces their roles in every company', function () {
    $beta = Company::forceCreate(['name' => 'Beta', 'slug' => 'beta', 'ruc' => '0000000000002', 'ciiu_id' => $this->company->ciiu_id]);
    $user = User::factory()->create();
    assignCompanyRole($user, $this->company, 'manager');

    $this->actingAs($this->admin)
        ->put(route('users.update', $user->email), [
            'name' => $user->name,
            'email' => $user->email,
            'companies' => [['id' => $beta->id, 'roles' => ['monitor', 'medical']]],
        ])
        ->assertSessionHasNoErrors();

    expect($user->isManager($this->company))->toBeFalse()
        ->and($user->isMonitor($beta))->toBeTrue()
        ->and($user->isMedical($beta))->toBeTrue()
        ->and($user->companyRoles()->count())->toBe(2);
});

test('each company needs at least one valid role and appears once', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), [
            'name' => 'Ana',
            'email' => 'ana@sisat.test',
            'password' => 'secreta123',
            'password_confirmation' => 'secreta123',
            'companies' => [
                ['id' => $this->company->id, 'roles' => []],
                ['id' => $this->company->id, 'roles' => ['admin']],
                ['id' => 999, 'roles' => ['manager']],
            ],
        ])
        ->assertSessionHasErrors(['companies.0.roles', 'companies.0.id', 'companies.1.roles.0', 'companies.2.id']);

    expect(User::count())->toBe(1);
});
