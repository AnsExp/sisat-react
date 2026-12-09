<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::prefix('/companies')->group(function () {
        Route::get('/', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('/{company:slug}', [CompanyController::class, 'show'])->name('companies.show');
        Route::post('/', [CompanyController::class, 'store'])->name('companies.store');
        Route::put('/{company:slug}', [CompanyController::class, 'update'])->name('companies.update');
        Route::get('/{company:slug}/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::post('/{company:slug}/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::post('/{company:slug}/employees/import', [EmployeeController::class, 'import'])->name('employees.import');
        Route::get('/{company:slug}/employees/{employee:id_card}', [EmployeeController::class, 'show'])->name('employees.show')->scopeBindings();
    });
});

require __DIR__.'/settings.php';
