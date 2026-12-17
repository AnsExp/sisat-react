<?php

use App\Enums\RiskLevel;
use App\Enums\WorkStaff;
use App\Models\CIIU;
use App\Models\Company;
use App\Models\SisatActivity;
use App\Models\SisatModule;
use App\Modules\ActivityCalculator;

/*
 * Activities whose cases only appear when something happens (an accident,
 * a disease, a request of a control entity, a change to plan) comply while
 * the company has none. The rest of the case boards are work to do, so
 * without cases they are pending.
 */

beforeEach(function () {
    ActivityCalculator::flush();
    $ciiu = CIIU::firstOrCreate(['code' => 'A0111'], ['description' => 'Cultivo', 'level' => RiskLevel::LOW]);
    $this->company = Company::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'ruc' => '0000000000001', 'ciiu_id' => $ciiu->id]);
});

function emptyCaseActivity(string $moduleSlug, string $slug): SisatActivity
{
    $module = SisatModule::firstOrCreate(['slug' => $moduleSlug], ['name' => $moduleSlug]);

    return SisatActivity::forceCreate([
        'name' => $slug,
        'slug' => $slug,
        'sisat_module_id' => $module->id,
        'responsable' => WorkStaff::PROFESSIONAL_MEDICAL,
        'rules' => [['workers_min' => 0, 'workers_max' => 50, 'levels' => ['low']]],
    ]);
}

test('an activity of events without cases complies', function (string $module, string $slug) {
    expect(ActivityCalculator::calculate($this->company, emptyCaseActivity($module, $slug)))->toEqual(1);
})->with([
    'data review (1.e)' => ['guidance-planning', 'data-review'],
    'management planning (1.f)' => ['guidance-planning', 'management-planning'],
    'work reintegration (2.3.g)' => ['information-analysis', 'work-reintegration-program'],
    'accidents (5.a)' => ['workplace-accidents', 'accident-investigation-procedure'],
    'clinical findings (7.b)' => ['occupational-diseases', 'clinical-findings-analysis'],
    'non occupational factors (7.c)' => ['occupational-diseases', 'non-occupational-factors-exclusion'],
    'disease investigation (7.d)' => ['occupational-diseases', 'occupational-disease-investigation'],
    'diseases records (9.d)' => ['records-maintenance', 'occupational-diseases-records'],
    'accidents records (9.e)' => ['records-maintenance', 'work-accidents-records'],
    'control entities records (9.h)' => ['records-maintenance', 'control-entities-records'],
]);

test('a case board of work to do without cases is pending', function (string $module, string $slug) {
    expect(ActivityCalculator::calculate($this->company, emptyCaseActivity($module, $slug)))->toEqual(0);
})->with([
    'primary health care (8.c)' => ['general-health-care', 'primary-health-care-program'],
    'quality improvement (10.a)' => ['monitoring-evaluation', 'quality-improvement-program'],
    'new health services needs (10.f)' => ['monitoring-evaluation', 'new-health-services-needs'],
]);
