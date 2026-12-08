<?php

use App\Http\Controllers\CIIUSearchController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('ciius/search', CIIUSearchController::class)->name('ciius.search');
    Route::resource('companies', CompanyController::class);
});

require __DIR__.'/settings.php';
