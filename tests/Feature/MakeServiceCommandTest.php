<?php

use Illuminate\Support\Facades\File;

$generatedServices = [
    'WorkspaceService.php',
    'PositionManagerService.php',
    'ReportService.php',
];

afterEach(function () use ($generatedServices) {
    foreach ($generatedServices as $service) {
        File::delete(app_path("Http/Service/{$service}"));
    }
});

test('it creates the service of a model with store, update and destroy', function () {
    $this->artisan('make:service', ['--model' => 'Workspace'])->assertSuccessful();

    $contents = File::get(app_path('Http/Service/WorkspaceService.php'));

    expect($contents)
        ->toContain('namespace App\Http\Service;')
        ->toContain('use App\Models\Workspace;')
        ->toContain('class WorkspaceService')
        ->toContain('public function store(Request $request): Workspace')
        ->toContain('public function update(Request $request, Workspace $workspace): Workspace')
        ->toContain('public function destroy(Workspace $workspace): void')
        ->not->toContain('{{');
});

test('it accepts a custom service name', function () {
    $this->artisan('make:service', ['name' => 'PositionManagerService', '--model' => 'Position'])->assertSuccessful();

    expect(File::get(app_path('Http/Service/PositionManagerService.php')))
        ->toContain('class PositionManagerService')
        ->toContain('public function destroy(Position $position): void');
});

test('it creates a generic service without a model', function () {
    $this->artisan('make:service', ['name' => 'ReportService'])->assertSuccessful();

    expect(File::get(app_path('Http/Service/ReportService.php')))
        ->toContain('class ReportService')
        ->toContain('public function update(Request $request, Model $model): Model');
});

test('it uses the default request when none is given', function () {
    $this->artisan('make:service', ['--model' => 'Workspace'])->assertSuccessful();

    expect(File::get(app_path('Http/Service/WorkspaceService.php')))
        ->toContain("use App\Models\Workspace;\nuse Illuminate\Http\Request;\nuse Illuminate\Support\Facades\DB;")
        ->toContain('public function store(Request $request): Workspace');
});

test('it receives the custom request in store and update', function () {
    $this->artisan('make:service', ['--model' => 'Workspace', '--request' => 'CompanyRequest'])->assertSuccessful();

    expect(File::get(app_path('Http/Service/WorkspaceService.php')))
        ->toContain("use App\Http\Requests\CompanyRequest;\nuse App\Models\Workspace;\nuse Illuminate\Support\Facades\DB;")
        ->not->toContain('use Illuminate\Http\Request;')
        ->toContain('public function store(CompanyRequest $request): Workspace')
        ->toContain('public function update(CompanyRequest $request, Workspace $workspace): Workspace');
});

test('it receives the custom request in a service without a model', function () {
    $this->artisan('make:service', ['name' => 'ReportService', '--request' => 'EmployeeRequest'])->assertSuccessful();

    expect(File::get(app_path('Http/Service/ReportService.php')))
        ->toContain("use App\Http\Requests\EmployeeRequest;\nuse Illuminate\Database\Eloquent\Model;")
        ->toContain('public function update(EmployeeRequest $request, Model $model): Model')
        ->toContain('public function destroy(Model $model): void');
});

test('it fails when the request does not exist', function () {
    $this->artisan('make:service', ['--model' => 'Workspace', '--request' => 'UnknownRequest'])->assertFailed();

    expect(File::exists(app_path('Http/Service/WorkspaceService.php')))->toBeFalse();
});

test('it fails when the model does not exist', function () {
    $this->artisan('make:service', ['--model' => 'Unknown'])->assertFailed();

    expect(File::exists(app_path('Http/Service/UnknownService.php')))->toBeFalse();
});

test('it fails without a name or a model', function () {
    $this->artisan('make:service')->assertFailed();
});

test('it does not overwrite an existing service', function () {
    $original = File::get(app_path('Http/Service/CompanyService.php'));

    $this->artisan('make:service', ['--model' => 'Company']);

    expect(File::get(app_path('Http/Service/CompanyService.php')))->toBe($original);
});
