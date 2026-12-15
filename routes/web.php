<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CurrentCompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeVitalSignController;
use App\Http\Controllers\EPPController;
use App\Http\Controllers\FemoController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\SisatController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VulnerabilityGroupController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureUserHasCompany;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', EnsureUserHasCompany::class])->group(function () {

    Route::get('/info', [InfoController::class, 'show'])->name('info.show');
    Route::put('/info', [InfoController::class, 'update'])->name('info.update');
    Route::post('/company-logo', [InfoController::class, 'updateLogo'])->name('info.logo');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::put('/current-company/{company:slug}', CurrentCompanyController::class)->name('current-company.update');
    Route::get('/epp', EPPController::class)->name('epp.activity');
    Route::get('/training', TrainingController::class)->name('training.activity');

    Route::prefix('/employees')->group(function () {

        Route::get('/', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/', [EmployeeController::class, 'store'])->name('employees.store');
        Route::put('/{employee:key}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::put('/{employee:key}/vital-signs', EmployeeVitalSignController::class)->name('employees.vital-signs');
        Route::put('/{employee:key}/vulnerability', [EmployeeController::class, 'vulnerability'])->name('employees.vulnerability');
        Route::post('/import', [EmployeeController::class, 'import'])->name('employees.import');
        Route::get('/dashboard', [EmployeeController::class, 'dashboard'])->name('employees.dashboard');
        Route::get('/{employee:key}', [EmployeeController::class, 'show'])->name('employees.show')->scopeBindings();

    });

    Route::prefix('/workspaces')->group(function () {

        Route::get('/', [WorkspaceController::class, 'index'])->name('workspaces.index');
        Route::post('/', [WorkspaceController::class, 'store'])->name('workspaces.store');

        Route::scopeBindings()->prefix('/{workspace}')->group(function () {
            Route::put('/', [WorkspaceController::class, 'update'])->name('workspaces.update');
            Route::delete('/', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');
            Route::post('/positions', [PositionController::class, 'store'])->name('positions.store');
            Route::put('/positions/{position}', [PositionController::class, 'update'])->name('positions.update');
            Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy');
        });

    });

    Route::prefix('/vulnerability-groups')->group(function () {

        Route::get('/', [VulnerabilityGroupController::class, 'index'])->name('vulnerability-groups.index');
        Route::get('/dashboard', [VulnerabilityGroupController::class, 'dashboard'])->name('vulnerability-groups.dashboard');
        Route::get('/{vulnerabilityGroup:slug}', [VulnerabilityGroupController::class, 'show'])->name('vulnerability-groups.show');

    });

    Route::prefix('/sisat')->group(function () {

        Route::get('/', [SisatController::class, 'show'])->name('sisat.show');

        // SISAT modules are global, not children of the company: no scoped bindings.
        Route::prefix('/{module:slug}')->withoutScopedBindings()->group(function () {

            Route::get('/', [SisatController::class, 'module'])->name('sisat.module');

            Route::prefix('/{activity:slug}')->group(function () {

                Route::get('/', [SisatController::class, 'activity'])->name('sisat.activity');
                Route::post('/', [SisatController::class, 'result'])->name('sisat.result');

            });

        });

    });

    Route::get('/documents/{document:sha256}', DocumentController::class)->name('document');

    Route::prefix('/femo')->group(function () {

        Route::get('/', [FemoController::class, 'index'])->name('femo.index');
        Route::get('/{employee:key}', [FemoController::class, 'form'])->name('femo.form');
        Route::post('/{employee:key}', [FemoController::class, 'store'])->name('femo.store');

    });

    Route::prefix('/companies')->group(function () {

        Route::get('/', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('/{company:slug}', [CompanyController::class, 'show'])->name('companies.show');
        Route::put('/{company:slug}', [CompanyController::class, 'update'])->name('companies.update');
        Route::delete('/{company:slug}', [CompanyController::class, 'destroy'])->name('companies.destroy');
        Route::post('/', [CompanyController::class, 'store'])->name('companies.store');

    });

    Route::prefix('/users')->group(function () {

        Route::get('/', [UserController::class, 'index'])->name('users.index')->can('read.users');
        Route::put('/{user:email}', [UserController::class, 'update'])->name('users.update')->can('update.users');
        Route::delete('/{user:email}', [UserController::class, 'destroy'])->name('users.destroy')->can('destroy.users');
        Route::post('/', [UserController::class, 'store'])->name('users.store')->can('store.users');

    });

    Route::prefix('/absences')->group(function () {

        Route::get('/', [AbsenceController::class, 'index'])->name('absences.index');
        Route::get('/dashboard', [AbsenceController::class, 'dashboard'])->name('absences.dashboard');
        Route::get('/{employee:key}', [AbsenceController::class, 'employee'])->name('absences.employee');
        Route::post('/{employee:key}', [AbsenceController::class, 'store'])->name('absences.store');

    });

});

// use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Str;

// Log::info(Str::of((string) Str::uuid())->replace(['-', '.'], '')->substr(0, 16)->lower()->toString());

require __DIR__.'/settings.php';
