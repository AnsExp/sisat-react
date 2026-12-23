<?php

namespace Database\Seeders;

use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * The super admin and the staff of the companies, with their accesses in
 * plain text to sign in while testing. It runs after CompanySeeder and
 * RoleSeeder: the roles are given in the seeded companies.
 */
class UsersSeeder extends Seeder
{
    /**
     * Staff by role: email => [name, password]. Every user gets their role
     * in one or more random companies, so a company can share its managers,
     * monitors and medical staff with others.
     *
     * @var array<string, array<string, array{0: string, 1: string}>>
     */
    private const STAFF = [
        'manager' => [
            'gerente1@sisat.test' => ['Carlos Andrade', 'gerente1'],
            'gerente2@sisat.test' => ['María Fernanda Cevallos', 'gerente2'],
            'gerente3@sisat.test' => ['Jorge Villacís', 'gerente3'],
            'gerente4@sisat.test' => ['Lucía Paredes', 'gerente4'],
            'gerente5@sisat.test' => ['Andrés Salazar', 'gerente5'],
        ],
        'monitor' => [
            'monitor1@sisat.test' => ['Diana Mora', 'monitor1'],
            'monitor2@sisat.test' => ['Pablo Quishpe', 'monitor2'],
            'monitor3@sisat.test' => ['Gabriela Ortiz', 'monitor3'],
            'monitor4@sisat.test' => ['Santiago Herrera', 'monitor4'],
            'monitor5@sisat.test' => ['Valeria Chávez', 'monitor5'],
        ],
        'medical' => [
            'medico1@sisat.test' => ['Dra. Paola Jaramillo', 'medico1'],
            'medico2@sisat.test' => ['Dr. Fernando Espinoza', 'medico2'],
            'medico3@sisat.test' => ['Dra. Verónica Loor', 'medico3'],
            'medico4@sisat.test' => ['Dr. Ricardo Benítez', 'medico4'],
            'medico5@sisat.test' => ['Dra. Natalia Guerrero', 'medico5'],
            'medico6@sisat.test' => ['Dr. Esteban Muñoz', 'medico6'],
        ],
    ];

    /**
     * Real professionals of the demo (references/empresas_clientes.xlsx) with
     * the medical role in the client companies they serve, by RUC. The
     * password is written here so it can be handed to each of them; it is
     * not their ID card, which is not kept: they type their professional
     * data in the FEMO form.
     *
     * @var array<string, array{name: string, password: string, companies: list<string>}>
     */
    public const PROFESSIONALS = [
        'carmen.rodriguez@segsasas.test' => ['name' => 'Carmen Mercedes Rodríguez Robalino', 'password' => 'ftKXyIhb3xdK', 'companies' => ['0992513357001']],
        'galo.coronel@segsasas.test' => ['name' => 'Galo Enrique Coronel Calle', 'password' => '9ZIKSMsxfeQq', 'companies' => ['0990389225001', '0990271712001', '0992513357001']],
        'anggie.barreto@segsasas.test' => ['name' => 'Anggie Andreina Barreto Morales', 'password' => 'GwxUlV3gWkn7', 'companies' => ['0992638125001']],
        'jorge.ullauri@segsasas.test' => ['name' => 'Jorge Eduardo Ullauri Sanchez', 'password' => 'LmrCUCK4Pwht', 'companies' => ['0992982047001']],
        'joel.chuva@segsasas.test' => ['name' => 'Joel David Chuva Sagbay', 'password' => 'ErtkVxuLFEcQ', 'companies' => ['0992982047001']],
        'aldo.ramon@segsasas.test' => ['name' => 'Aldo Javier Ramon Caraguay', 'password' => 'tgiKwjZH497q', 'companies' => ['0992982047001']],
        'fabricio.gomez@segsasas.test' => ['name' => 'Fabricio Rafael Gomez Alvarado', 'password' => 'a8iVpVAsLjdC', 'companies' => ['0992982047001']],
        'kelvin.intriago@segsasas.test' => ['name' => 'Kelvin Dario Intriago Moreira', 'password' => 'yvxszGvhBR28', 'companies' => ['0992982047001']],
    ];

    public function run(): void
    {
        $user = User::updateOrCreate([
            'email' => 'rooseveltabrigo@gmail.com',
        ], [
            'name' => 'Roosevelt Stalin Remache Abrigo',
            'email' => 'rooseveltabrigo@gmail.com',
            'password' => Hash::make('roosevelt99'),
        ]);

        $user->forceFill(['is_super_admin' => true])->save();

        $companies = Company::all();

        if ($companies->isEmpty()) {
            return;
        }

        foreach (self::STAFF as $role => $staff) {
            $users = collect($staff)->map(fn (array $access, string $email) => User::updateOrCreate(
                ['email' => $email],
                ['name' => $access[0], 'password' => Hash::make($access[1]), 'email_verified_at' => now()],
            ))->values();

            $this->assignRandomly(CompanyRole::from($role), $users, $companies);
        }

        $this->seedDoctors();
        $this->seedProfessionals();

        setPermissionsTeamId(null);
    }

    /**
     * Every company gets one user with the role, and every user at least one
     * company: the companies are dealt in turns over the shuffled users, so
     * with more companies than users some users work for several companies.
     *
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Company>  $companies
     */
    private function assignRandomly(CompanyRole $role, Collection $users, Collection $companies): void
    {
        $users = $users->shuffle()->values();

        foreach ($companies->shuffle()->values() as $index => $company) {
            $user = $users[$index % $users->count()];

            setPermissionsTeamId($company->id);
            $user->assignRole($role->value);
            $user->unsetRelation('roles');
        }
    }

    /**
     * Doctor data for the medical staff but the last one, so the FEMO form
     * shows both cases: the professional filled from the doctor, and typed.
     */
    private function seedDoctors(): void
    {
        $emails = array_slice(array_keys(self::STAFF['medical']), 0, -1);

        foreach ($emails as $index => $email) {
            $number = $index + 1;

            Doctor::updateOrCreate(['user_id' => User::where('email', $email)->value('id')], [
                'id_card' => sprintf('17%08d', 10_000_000 + $number),
                'professional_code' => sprintf('MSP-%05d', 41_000 + $number),
                'specialty' => 'Medicina ocupacional',
                'phone' => sprintf('099%07d', 1_234_500 + $number),
                'email' => $email,
            ]);
        }
    }

    /**
     * Creates or updates the real professionals with the password written
     * above and the medical role in their companies.
     */
    private function seedProfessionals(): void
    {
        foreach (self::PROFESSIONALS as $email => $professional) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $professional['name'],
                'password' => Hash::make($professional['password']),
                'email_verified_at' => now(),
            ]);

            foreach (Company::whereIn('ruc', $professional['companies'])->get() as $company) {
                setPermissionsTeamId($company->id);
                $user->assignRole(CompanyRole::MEDICAL->value);
                $user->unsetRelation('roles');
            }
        }
    }
}
