<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use professionalweb\IntegrationHub\IntegrationHub\Http\Controllers\EventController;

Route::group(['prefix' => 'api/v1', 'middleware' => ['api']], static function (): void {
    Route::group(['middleware' => ['auth']], static function (): void {
        Route::get('/events', [EventController::class, 'index']);
        Route::get('/events/{id}', [EventController::class, 'view']);
        Route::post('/events/{id}', [EventController::class, 'store']);
        Route::delete('/events/{id}', [EventController::class, 'destroy']);
    });

    Route::post('events', [config('integration-hub.intake-controller', EventController::class), 'store'])
        ->middleware('b2bAuth');
});
