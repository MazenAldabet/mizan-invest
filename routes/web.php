<?php

use App\Http\Controllers\MarketDataController;
use App\Http\Controllers\ResearchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [ResearchController::class, 'dashboard'])->name('dashboard');
    Route::get('screener', [ResearchController::class, 'screener'])->name('screener');
    Route::get('stocks/{security}', [ResearchController::class, 'stock'])->whereNumber('security')->name('stock');

    Route::middleware('can:manage-market-data')->prefix('data')->name('data.')->group(function () {
        Route::get('/', [MarketDataController::class, 'index'])->name('index');
        Route::post('snapshot', [MarketDataController::class, 'snapshot'])->name('snapshot');
        Route::post('run', [MarketDataController::class, 'run'])->name('run');
        Route::post('refresh', [MarketDataController::class, 'refresh'])->name('refresh');
    });
});

require __DIR__.'/settings.php';
