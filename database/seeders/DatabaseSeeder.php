<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CiiuSeeder::class,
            CiuoSeeder::class,
            CieSeeder::class,
            VulnerabilityGroupSeeder::class,
            CompanySeeder::class,
            // National holidays, for every company.
            HolidaySeeder::class,
            // After the companies: it evaluates their employees.
            FemoSeeder::class,
            // After the companies: it uses their areas and positions.
            RiskMatrixSeeder::class,
            // After the companies: it calls their employees.
            TrainingSeeder::class,
            // After the companies: the medications each one keeps.
            MedicalKitSeeder::class,
            // After the medications and the diagnoses: the cares use both.
            DispensaryCareSeeder::class,
            // After the roles and the companies: it gives roles in the companies.
            UsersSeeder::class,
            SisatSeeder::class,
            // After the companies, their staff and the activities.
            SisatResultSeeder::class,
            // Last: fictitious trail for the demo, on the records and the staff.
            AuditLogSeeder::class,
        ]);
    }
}
