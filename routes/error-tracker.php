<?php

use Illuminate\Support\Facades\Route;
use JasimK\LaravelErrorTracker\Http\Controllers\ErrorTrackerController;

Route::get('unprocessed', [ErrorTrackerController::class, 'unprocessed'])
    ->name('error-tracker.unprocessed');

Route::get('errors/{id}', [ErrorTrackerController::class, 'show'])
    ->name('error-tracker.show');

Route::post('errors/{id}/processed', [ErrorTrackerController::class, 'markProcessed'])
    ->name('error-tracker.processed');
