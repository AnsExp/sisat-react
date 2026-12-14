<?php

namespace Database\Seeders;

use App\Enums\Gender;
use App\Models\Ciuo;
use App\Models\Employee;
use App\Models\Position;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genders = [Gender::MALE->value, Gender::FEMALE->value];
        $ciuoIds = Ciuo::where('level', 4)->pluck('id');
        for ($i = 0; $i < 1000; $i++) {
            $position = Position::inRandomOrder()->first();
            $gender = fake()->randomElement($genders);
            Employee::create([
                'key' => Employee::generateKey(),
                'first_name' => fake()->firstName($gender),
                'second_first_name' => fake()->optional()->firstName($gender),
                'last_name' => fake()->lastName($gender),
                'second_last_name' => fake()->optional()->lastName($gender),
                'gender' => $gender,
                'email' => fake()->email(),
                'phone' => fake()->phoneNumber(),
                'id_card' => fake()->numerify('##########'),
                'position_id' => $position->id,
                'workspace_id' => $position->workspace->id,
                'company_id' => $position->workspace->company->id,
                'ciuo_id' => $ciuoIds->random(),
            ]);
        }
    }
}
