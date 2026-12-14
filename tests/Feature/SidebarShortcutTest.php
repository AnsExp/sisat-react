<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Models\User;

function createShortcutActivity(string $moduleSlug, string $activitySlug): void
{
    $module = SisatModule::forceCreate(['name' => $moduleSlug, 'slug' => $moduleSlug]);

    SisatActivity::forceCreate([
        'name' => $activitySlug,
        'slug' => $activitySlug,
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [],
    ]);
}

test('the sidebar shortcuts lead to their sisat activity', function (string $route, string $moduleSlug, string $activitySlug) {
    $this->actingAs(User::factory()->superAdmin()->create());
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
    createShortcutActivity($moduleSlug, $activitySlug);

    $this->get(route($route))->assertRedirect(route('sisat.activity', [$moduleSlug, $activitySlug]));
})->with([
    'epp' => ['epp.activity', 'information-analysis', 'ppe-efficiency-evaluation'],
    'capacitaciones' => ['training.activity', 'communication-training', 'health-safety-training'],
]);
