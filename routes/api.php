<?php

use App\Http\Controllers\ExcatrackController;
use Illuminate\Support\Facades\Route;

Route::post('/telemetry', [ExcatrackController::class, 'telemetry'])->name('telemetry.store');
Route::get('/fleet', [ExcatrackController::class, 'fleet'])->name('fleet.index');
Route::get('/operator-detections', [ExcatrackController::class, 'operatorHistory'])->name('operator-detections.index');
