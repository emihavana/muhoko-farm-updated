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
use Illuminate\Support\Facades\Http;

Route::redirect('/', '/login')->name('home');
Route::get('/ai-test', function () {
    $model = config('services.gemini.model');

    $response = Http::withHeaders([
        'x-goog-api-key' => config('services.gemini.key'),
    ])
    ->timeout(60)
    ->retry(3, 2000, function ($exception, $request) {
        // retry only on overload or rate limit errors
        $status = method_exists($exception, 'response') ? $exception->response?->status() : null;
        return in_array($status, [429, 500, 503]);
    }, throw: false)
    ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
        'contents' => [[
            'parts' => [['text' => 'write me  a short poem about a cow named Bessie']],
        ]],
    ]);
    if ($response->failed()) {
        return response()->json([
            'status' => $response->status(),
            'error'  => $response->json(),
        ], 500);
    }

    return $response->json('candidates.0.content.parts.0.text');
});
Route::get('/ai-image-test', function () {
    $model = config('services.gemini.model');
    $path  = storage_path('app/test-page.jpg');

    if (!file_exists($path)) {
        return 'Put a photo at storage/app/test-page.jpg first';
    }

    $response = Http::withHeaders([
            'x-goog-api-key' => config('services.gemini.key'),
        ])
        ->timeout(90)
        ->retry(3, 2000, throw: false)
        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
            'contents' => [[
                'parts' => [
                    ['text' => 'Read this handwritten page. Return only JSON: an array of objects with keys cow_tag, event, date. Use null for anything you cannot read.'],
                    ['inline_data' => [
                        'mime_type' => 'image/jpeg',
                        'data'      => base64_encode(file_get_contents($path)),
                    ]],
                ],
            ]],
            'generationConfig' => ['responseMimeType' => 'application/json'],
        ]);

    if ($response->failed()) {
        return response()->json(['status' => $response->status(), 'error' => $response->json()], 500);
    }

    return response($response->json('candidates.0.content.parts.0.text'))
        ->header('Content-Type', 'application/json');
});

use Illuminate\Http\Request;


Route::view('/scan', 'scan');

Route::post('/scan', function (Request $request) {
    $request->validate(['image' => 'required|image|max:10240']);

    $file  = $request->file('image');
    $model = config('services.gemini.model');

    $response = Http::withHeaders([
            'x-goog-api-key' => config('services.gemini.key'),
        ])
        ->timeout(90)
        ->retry(3, 2000, throw: false)
        ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
            'contents' => [[
                'parts' => [
                    ['text' => 'Read this handwritten page. Return only JSON: an array of objects with keys cow_tag, event, date. Use null for anything you cannot read.'],
                    ['inline_data' => [
                        'mime_type' => $file->getMimeType(),
                        'data'      => base64_encode(file_get_contents($file->getRealPath())),
                    ]],
                ],
            ]],
            'generationConfig' => ['responseMimeType' => 'application/json'],
        ]);

    if ($response->failed()) {
        return response()->json(['error' => 'AI is busy or failed, try again', 'status' => $response->status()], 500);
    }

    return response($response->json('candidates.0.content.parts.0.text'))
        ->header('Content-Type', 'application/json');
});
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