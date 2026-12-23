<?php

use App\Enums\CompanyRole;
use App\Enums\RiskLevel;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UsersSeeder;

function seedStaffCompanies(int $count): void
{
    $ciiu = CIIU::forceCreate(['code' => 'A0111', 'description' => 'Cultivo', 'level' => RiskLevel::LOW]);

    foreach (range(1, $count) as $number) {
        Company::forceCreate([
            'name' => "Empresa {$number}",
            'slug' => "empresa-{$number}",
            'ruc' => sprintf('%013d', $number),
            'ciiu_id' => $ciiu->id,
        ]);
    }
}

test('the seeded super admin can work on every company', function () {
    seedStaffCompanies(2);
    $this->seed([RoleSeeder::class, UsersSeeder::class]);

    expect(User::where('email', 'rooseveltabrigo@gmail.com')->sole()->isSuperAdmin())->toBeTrue()
        ->and(User::where('is_super_admin', true)->count())->toBe(1);
});

test('every company gets one user of each role and every staff user works for a company', function () {
    seedStaffCompanies(15);
    $this->seed([RoleSeeder::class, UsersSeeder::class]);

    $staff = User::where('is_super_admin', false)->whereNotIn('email', array_keys(UsersSeeder::PROFESSIONALS))->get();

    expect($staff)->toHaveCount(16);

    foreach (Company::all() as $company) {
        foreach (CompanyRole::cases() as $role) {
            expect($staff->filter(fn (User $user) => $user->hasRoleInCompany($role, $company)))->toHaveCount(1);
        }
    }

    foreach ($staff as $user) {
        expect(Company::all()->contains(fn (Company $company) => $user->isManager($company) || $user->isMonitor($company) || $user->isMedical($company)))->toBeTrue();
    }
});

test('a staff user can sign in with the password of the seeder', function () {
    seedStaffCompanies(1);
    $this->seed([RoleSeeder::class, UsersSeeder::class]);

    $this->post(route('login.store'), ['email' => 'medico1@sisat.test', 'password' => 'medico1'])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();
});

test('the real professionals get the medical role in their companies and the password of the seeder', function () {
    seedStaffCompanies(1);
    $ciiu = CIIU::sole();
    $ecuapar = Company::forceCreate(['name' => 'ECUAPAR', 'slug' => 'ecuapar', 'ruc' => '0990389225001', 'ciiu_id' => $ciiu->id]);
    $imporparis = Company::forceCreate(['name' => 'IMPORPARIS', 'slug' => 'imporparis', 'ruc' => '0992638125001', 'ciiu_id' => $ciiu->id]);

    $this->seed([RoleSeeder::class, UsersSeeder::class]);

    $galo = User::where('email', 'galo.coronel@segsasas.test')->sole();

    expect($galo->isMedical($ecuapar))->toBeTrue()
        ->and($galo->isMedical($imporparis))->toBeFalse()
        ->and(User::where('email', 'anggie.barreto@segsasas.test')->sole()->isMedical($imporparis))->toBeTrue();

    $this->post(route('login.store'), ['email' => 'galo.coronel@segsasas.test', 'password' => UsersSeeder::PROFESSIONALS['galo.coronel@segsasas.test']['password']])
        ->assertRedirect(route('dashboard'));
});

test('the guests of the first demo get only the medical role in Yilport and can sign in', function (string $email) {
    seedStaffCompanies(1);
    $yilport = Company::forceCreate(['name' => 'YILPORT', 'slug' => 'yilport', 'ruc' => '0992982047001', 'ciiu_id' => CIIU::sole()->id]);

    $this->seed([RoleSeeder::class, UsersSeeder::class]);

    $guest = User::where('email', $email)->sole();

    expect($guest->isMedical($yilport))->toBeTrue()
        ->and($guest->isManager($yilport))->toBeFalse()
        ->and($guest->isMonitor($yilport))->toBeFalse()
        ->and($guest->isMedical(Company::where('slug', 'empresa-1')->sole()))->toBeFalse();

    $this->post(route('login.store'), ['email' => $email, 'password' => UsersSeeder::PROFESSIONALS[$email]['password']])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($guest);
})->with([
    'jorge.ullauri@segsasas.test',
    'joel.chuva@segsasas.test',
    'aldo.ramon@segsasas.test',
    'fabricio.gomez@segsasas.test',
    'kelvin.intriago@segsasas.test',
]);
