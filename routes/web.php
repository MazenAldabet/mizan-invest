<?php

use App\Http\Controllers\MarketDataController;
use App\Http\Controllers\PaperTradingController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\ResearchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [ResearchController::class, 'dashboard'])->name('dashboard');
    Route::get('recommendations', [RecommendationController::class, 'index'])->name('recommendations.index');
    Route::middleware(['can:manage-market-data', 'throttle:6,1'])->group(function () {
        Route::post('recommendations/{recommendation}/explain', [RecommendationController::class, 'explain'])->whereNumber('recommendation')->name('recommendations.explain');
        Route::post('recommendations/backtest', [RecommendationController::class, 'backtest'])->name('recommendations.backtest');
    });
    Route::middleware('can:manage-market-data')->prefix('trading')->name('trading.')->group(function () {
        Route::get('/', [PaperTradingController::class, 'index'])->name('index');
        Route::post('stop', [PaperTradingController::class, 'action'])->name('stop');
        Route::middleware('throttle:30,1')->group(function () {
            Route::post('account', [PaperTradingController::class, 'open'])->name('account');
            Route::post('orders', [PaperTradingController::class, 'action'])->name('buy');
            Route::post('orders/{order}/{action}', [PaperTradingController::class, 'action'])
                ->whereNumber('order')->whereIn('action', ['mark', 'close', 'cancel', 'amend'])->name('order');
        });
    });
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
