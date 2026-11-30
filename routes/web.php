<?php

use App\Http\Controllers\ExcatrackController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ExcatrackController::class, 'dashboard'])->name('dashboard');
Route::get('/excatrack', [ExcatrackController::class, 'dashboard'])->name('excatrack.dashboard');

Route::post('/excatrack/simulasi-pencurian/{excavator}', [ExcatrackController::class, 'simulateTheft'])
    ->name('excatrack.simulate-theft');

Route::post('/excatrack/reset', [ExcatrackController::class, 'resetDemo'])
    ->name('excatrack.reset');

Route::get('/excatrack/export', [ExcatrackController::class, 'exportCsv'])
    ->name('excatrack.export');
