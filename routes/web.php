<?php

use App\Http\Controllers\ResearchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [ResearchController::class, 'dashboard'])->name('dashboard');
    Route::get('screener', [ResearchController::class, 'screener'])->name('screener');
});

require __DIR__.'/settings.php';
