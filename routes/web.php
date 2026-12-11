<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CurrentCompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FemoController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\SisatController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureUserHasCompany;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified', EnsureUserHasCompany::class])->group(function () {

    Route::get('info', InfoController::class)->name('info');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::put('/current-company/{company:slug}', CurrentCompanyController::class)->name('current-company.update');

    Route::prefix('/companies')->group(function () {

        Route::get('/', [CompanyController::class, 'index'])->name('companies.index');
        Route::post('/', [CompanyController::class, 'store'])->name('companies.store');

        Route::prefix('/{company:slug}')->group(function () {

            Route::get('/', [CompanyController::class, 'show'])->name('companies.show');
            Route::put('/', [CompanyController::class, 'update'])->name('companies.update');

            Route::prefix('/employees')->group(function () {

                Route::get('/', [EmployeeController::class, 'index'])->name('employees.index');
                Route::post('/', [EmployeeController::class, 'store'])->name('employees.store');
                Route::post('/import', [EmployeeController::class, 'import'])->name('employees.import');
                Route::get('/dashboard', [EmployeeController::class, 'dashboard'])->name('employees.dashboard');
                Route::get('/{employee:id_card}', [EmployeeController::class, 'show'])->name('employees.show')->scopeBindings();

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

        });

    });

    Route::prefix('/sisat')->group(function () {

        Route::get('/', [SisatController::class, 'index'])->name('sisat.index');

        Route::prefix('/{company:slug}')->group(function () {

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

    });

    Route::get('/documents/{document:sha256}', DocumentController::class)->name('document');

    Route::prefix('/femo')->group(function () {

        Route::get('/', [FemoController::class, 'index'])->name('femo.index');
        Route::get('/{employee:id_card}', [FemoController::class, 'form'])->name('femo.form');
        Route::post('/{employee:id_card}', [FemoController::class, 'store'])->name('femo.store');

    });

});

require __DIR__.'/settings.php';
