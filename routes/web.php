<?php

use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\AnnualPlanController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CieController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CurrentCompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispensaryCareController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\EPPController;
use App\Http\Controllers\FemoController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\MedicalKitController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\QuickSearchController;
use App\Http\Controllers\RiskMatrixController;
use App\Http\Controllers\SisatController;
use App\Http\Controllers\TrainingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VulnerabilityGroupController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureUserHasCompany;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', EnsureUserHasCompany::class])->group(function () {

    Route::get('/info', [InfoController::class, 'show'])->name('info.show')->middleware('permission:read.company-info');
    Route::put('/info', [InfoController::class, 'update'])->name('info.update')->middleware('permission:update.company-info');
    Route::post('/company-logo', [InfoController::class, 'updateLogo'])->name('info.logo')->middleware('permission:update.company-info');
    Route::get('/info/annual-plan', AnnualPlanController::class)->name('info.annual-plan')->middleware('permission:read.annual-plan');
    Route::get('/dashboard', DashboardController::class)->name('dashboard')->middleware('permission:read.dashboard');

    Route::put('/current-company/{company:slug}', CurrentCompanyController::class)->name('current-company.update');
    Route::get('/quick-search', QuickSearchController::class)->name('quick-search')->middleware('permission:read.employees|read.sisat');
    Route::get('/cies', CieController::class)->name('cies.search')->middleware('permission:store.femo|store.absences|update.absences|store.dispensary-cares|update.dispensary-cares');
    Route::get('/epp', EPPController::class)->name('epp.activity')->middleware('permission:read.sisat');
    Route::get('/training', [TrainingController::class, 'index'])->name('training.activity')->middleware('permission:read.sisat');

    Route::prefix('/trainings')->middleware('permission:update.sisat-security|update.sisat-medical')->group(function () {

        Route::post('/', [TrainingController::class, 'store'])->name('trainings.store');
        Route::put('/{training}', [TrainingController::class, 'update'])->name('trainings.update');
        Route::post('/{training}/execute', [TrainingController::class, 'execute'])->name('trainings.execute');
        Route::delete('/{training}', [TrainingController::class, 'destroy'])->name('trainings.destroy');

    });

    Route::prefix('/employees')->group(function () {

        Route::get('/', [EmployeeController::class, 'index'])->name('employees.index')->middleware('permission:read.employees');
        Route::post('/', [EmployeeController::class, 'store'])->name('employees.store')->middleware('permission:store.employees');
        Route::put('/{employee:key}', [EmployeeController::class, 'update'])->name('employees.update')->middleware('permission:update.employees');
        Route::post('/{employee:key}/dismiss', [EmployeeController::class, 'dismiss'])->name('employees.dismiss')->middleware('permission:destroy.employees');
        Route::post('/{employee:key}/readmit', [EmployeeController::class, 'readmit'])->name('employees.readmit')->middleware('permission:destroy.employees');
        Route::post('/{employee:key}/documents', [EmployeeDocumentController::class, 'store'])->name('employees.documents.store')->middleware('permission:store.employee-documents');
        Route::put('/{employee:key}/vulnerability', [EmployeeController::class, 'vulnerability'])->name('employees.vulnerability')->middleware('permission:update.employee-vulnerabilities');
        Route::post('/import', [EmployeeController::class, 'import'])->name('employees.import')->middleware('permission:import.employees');
        Route::get('/dashboard', [EmployeeController::class, 'dashboard'])->name('employees.dashboard')->middleware('permission:dashboard.employees');
        Route::get('/{employee:key}', [EmployeeController::class, 'show'])->name('employees.show')->middleware('permission:read.employees');

    });

    Route::prefix('/workspaces')->group(function () {

        Route::get('/', [WorkspaceController::class, 'index'])->name('workspaces.index')->middleware('permission:read.workspaces');
        Route::post('/', [WorkspaceController::class, 'store'])->name('workspaces.store')->middleware('permission:store.workspaces');

        Route::scopeBindings()->prefix('/{workspace}')->group(function () {
            Route::put('/', [WorkspaceController::class, 'update'])->name('workspaces.update')->middleware('permission:update.workspaces');
            Route::delete('/', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy')->middleware('permission:destroy.workspaces');
            Route::post('/positions', [PositionController::class, 'store'])->name('positions.store')->middleware('permission:store.positions');
            Route::put('/positions/{position}', [PositionController::class, 'update'])->name('positions.update')->middleware('permission:update.positions');
            Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('positions.destroy')->middleware('permission:destroy.positions');
        });

    });

    Route::prefix('/vulnerability-groups')->group(function () {

        Route::get('/', [VulnerabilityGroupController::class, 'index'])->name('vulnerability-groups.index')->middleware('permission:read.vulnerability-groups');
        Route::get('/dashboard', [VulnerabilityGroupController::class, 'dashboard'])->name('vulnerability-groups.dashboard')->middleware('permission:read.vulnerability-groups');
        Route::get('/{vulnerabilityGroup:slug}', [VulnerabilityGroupController::class, 'show'])->name('vulnerability-groups.show')->middleware('permission:read.vulnerability-groups');

    });

    Route::prefix('/sisat')->group(function () {

        Route::get('/', [SisatController::class, 'show'])->name('sisat.show')->middleware('permission:read.sisat');

        // SISAT modules are global, not children of the company: no scoped bindings.
        Route::prefix('/{module:slug}')->withoutScopedBindings()->group(function () {

            Route::get('/', [SisatController::class, 'module'])->name('sisat.module')->middleware('permission:read.sisat');

            Route::prefix('/{activity:slug}')->group(function () {

                Route::get('/', [SisatController::class, 'activity'])->name('sisat.activity')->middleware('permission:read.sisat');
                Route::post('/', [SisatController::class, 'result'])->name('sisat.result')->middleware('permission:update.sisat-security|update.sisat-medical');

            });

        });

    });

    Route::get('/documents/{document}', DocumentController::class)->whereNumber('document')->name('document')->middleware('permission:read.documents');

    Route::prefix('/femo')->group(function () {

        Route::get('/', [FemoController::class, 'index'])->name('femo.index')->middleware('permission:read.femo');
        Route::get('/{employee:key}', [FemoController::class, 'form'])->name('femo.form')->middleware('permission:read.femo');
        Route::post('/{employee:key}', [FemoController::class, 'store'])->name('femo.store')->middleware('permission:store.femo');

    });

    Route::prefix('/companies')->group(function () {

        Route::get('/', [CompanyController::class, 'index'])->name('companies.index')->middleware('permission:read.companies');
        Route::get('/{company:slug}', [CompanyController::class, 'show'])->name('companies.show')->middleware('permission:read.companies');
        Route::put('/{company:slug}', [CompanyController::class, 'update'])->name('companies.update')->middleware('permission:update.companies');
        Route::delete('/{company:slug}', [CompanyController::class, 'destroy'])->name('companies.destroy')->middleware('permission:destroy.companies');
        Route::post('/', [CompanyController::class, 'store'])->name('companies.store')->middleware('permission:store.companies');

    });

    Route::prefix('/users')->group(function () {

        Route::get('/', [UserController::class, 'index'])->name('users.index')->middleware('permission:read.users');
        Route::put('/{user:email}', [UserController::class, 'update'])->name('users.update')->middleware('permission:update.users');
        Route::delete('/{user:email}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:destroy.users');
        Route::post('/', [UserController::class, 'store'])->name('users.store')->middleware('permission:store.users');

    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:read.audit-logs');

    Route::prefix('/holidays')->group(function () {

        Route::get('/', [HolidayController::class, 'index'])->name('holidays.index')->middleware('permission:read.holidays');
        Route::post('/', [HolidayController::class, 'store'])->name('holidays.store')->middleware('permission:store.holidays');
        Route::put('/{holiday}', [HolidayController::class, 'update'])->name('holidays.update')->middleware('permission:update.holidays');
        Route::delete('/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy')->middleware('permission:destroy.holidays');

    });

    Route::prefix('/absences')->group(function () {

        Route::get('/', [AbsenceController::class, 'index'])->name('absences.index')->middleware('permission:read.absences');
        Route::get('/dashboard', [AbsenceController::class, 'dashboard'])->name('absences.dashboard')->middleware('permission:read.absences');
        Route::get('/{employee:key}', [AbsenceController::class, 'employee'])->name('absences.employee')->middleware('permission:read.absences');
        Route::post('/{employee:key}', [AbsenceController::class, 'store'])->name('absences.store')->middleware('permission:store.absences');
        Route::put('/{employee:key}/{absence}', [AbsenceController::class, 'update'])->name('absences.update')->middleware('permission:update.absences');
        Route::delete('/{employee:key}/{absence}', [AbsenceController::class, 'destroy'])->name('absences.destroy')->middleware('permission:destroy.absences');

    });

    Route::prefix('/dispensary')->group(function () {

        Route::get('/', [DispensaryCareController::class, 'index'])->name('dispensary.index')->middleware('permission:read.dispensary-cares');
        Route::get('/dashboard', [DispensaryCareController::class, 'dashboard'])->name('dispensary.dashboard')->middleware('permission:read.dispensary-cares');
        Route::get('/dashboard/pdf', [DispensaryCareController::class, 'dashboardPdf'])->name('dispensary.dashboard.pdf')->middleware('permission:read.dispensary-cares');
        Route::post('/{employee:key}', [DispensaryCareController::class, 'store'])->name('dispensary.store')->middleware('permission:store.dispensary-cares');
        Route::put('/{dispensaryCare}', [DispensaryCareController::class, 'update'])->name('dispensary.update')->middleware('permission:update.dispensary-cares');
        Route::delete('/{dispensaryCare}', [DispensaryCareController::class, 'destroy'])->name('dispensary.destroy')->middleware('permission:destroy.dispensary-cares');

    });

    Route::prefix('/medical-kits')->group(function () {

        Route::get('/', [MedicalKitController::class, 'index'])->name('medical-kits.index')->middleware('permission:read.medical-kits');
        Route::post('/', [MedicalKitController::class, 'store'])->name('medical-kits.store')->middleware('permission:store.medical-kits');
        Route::get('/{medicalKit}', [MedicalKitController::class, 'show'])->name('medical-kits.show')->middleware('permission:read.medical-kits');
        Route::put('/{medicalKit}', [MedicalKitController::class, 'update'])->name('medical-kits.update')->middleware('permission:update.medical-kits');
        Route::post('/{medicalKit}/movements', [MedicalKitController::class, 'storeMovement'])->name('medical-kits.movements.store')->middleware('permission:update.medical-kits');

    });

    // It signs in the browser, so there is nothing to send here (D-063). A tool
    // for every user, without permission on purpose (D-075).
    Route::inertia('/electronic-signature', 'electronic-signature/index')->name('electronic-signature.index');

    Route::prefix('/risk-matrices')->group(function () {

        Route::get('/', [RiskMatrixController::class, 'index'])->name('risk-matrices.index')->middleware('permission:read.risk-matrices');
        Route::post('/', [RiskMatrixController::class, 'store'])->name('risk-matrices.store')->middleware('permission:store.risk-matrices');

        Route::scopeBindings()->prefix('/{riskMatrix}')->group(function () {
            Route::get('/', [RiskMatrixController::class, 'show'])->name('risk-matrices.show')->middleware('permission:read.risk-matrices');
            Route::put('/', [RiskMatrixController::class, 'update'])->name('risk-matrices.update')->middleware('permission:update.risk-matrices');
            Route::post('/hazards', [RiskMatrixController::class, 'storeHazard'])->name('risk-matrices.hazards.store')->middleware('permission:update.risk-matrices');
            Route::put('/hazards/{hazard}', [RiskMatrixController::class, 'updateHazard'])->name('risk-matrices.hazards.update')->middleware('permission:update.risk-matrices');
            Route::delete('/hazards/{hazard}', [RiskMatrixController::class, 'destroyHazard'])->name('risk-matrices.hazards.destroy')->middleware('permission:update.risk-matrices');
        });

    });

});

// use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Str;

// Log::info(Str::of((string) Str::uuid())->replace(['-', '.'], '')->substr(0, 16)->lower()->toString());

require __DIR__.'/settings.php';
