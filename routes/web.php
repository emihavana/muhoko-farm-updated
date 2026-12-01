<?php

use App\Http\Controllers\AnimalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\HealthBreedingController;
use App\Http\Controllers\LactationPerformanceController;
use App\Http\Controllers\MilkRecordController;
use App\Http\Controllers\MilkSaleController;
use App\Http\Controllers\ReportsAnalyticsController;
use App\Http\Controllers\SireController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/lactation-performance', [LactationPerformanceController::class, 'index'])->name('lactation-performance.index');
    Route::get('/reports-analytics', [ReportsAnalyticsController::class, 'index'])->name('reports-analytics.index');
    Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
    Route::get('/finance/export', [FinanceController::class, 'export'])->name('finance.export');
    Route::post('/transactions', [FinanceController::class, 'store'])->name('transactions.store');
    Route::delete('/transactions/{transaction}', [FinanceController::class, 'destroy'])->name('transactions.destroy');
    Route::get('/sires', [SireController::class, 'index'])->name('sires.index');
    Route::post('/sires', [SireController::class, 'store'])->name('sires.store');
    Route::put('/sires/{sire}', [SireController::class, 'update'])->name('sires.update');
    Route::delete('/sires/{sire}', [SireController::class, 'destroy'])->name('sires.destroy');
    Route::resource('animals', AnimalController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
    Route::post('/animals/{animal}/pictures', [AnimalController::class, 'storePicture'])->name('animals.pictures.store');
    Route::get('/animals/{animal}/pictures/{picture}', [AnimalController::class, 'showPicture'])->name('animals.pictures.show');
    Route::patch('/animals/{animal}/pictures/{picture}/primary', [AnimalController::class, 'setPrimaryPicture'])->name('animals.pictures.primary');
    Route::delete('/animals/{animal}/pictures/{picture}', [AnimalController::class, 'destroyPicture'])->name('animals.pictures.destroy');
    Route::post('/animals/{animal}/lactations/start', [AnimalController::class, 'startLactation'])->name('animals.lactations.start');
    Route::post('/animals/{animal}/lactations/end', [AnimalController::class, 'endLactation'])->name('animals.lactations.end');
    Route::post('/milk-records', [MilkRecordController::class, 'store'])->name('milk-records.store');
    Route::delete('/milk-records/{milkRecord}', [MilkRecordController::class, 'destroy'])->name('milk-records.destroy');
    Route::post('/milk-sales', [MilkSaleController::class, 'store'])->name('milk-sales.store');
    Route::delete('/milk-sales/{milkSale}', [MilkSaleController::class, 'destroy'])->name('milk-sales.destroy');
    Route::get('/milk-records', [MilkRecordController::class, 'index'])->name('milk-records.index');
    Route::get('/health-breeding', [HealthBreedingController::class, 'index'])->name('health-breeding.index');
    Route::post('/health-records', [HealthBreedingController::class, 'store'])->name('health-records.store');
    Route::delete('/health-records/{healthRecord}', [HealthBreedingController::class, 'destroy'])->name('health-records.destroy');
});
Route::get('/', fn () => redirect('/dashboard'));

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
