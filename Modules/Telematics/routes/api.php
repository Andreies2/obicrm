<?php

use Illuminate\Support\Facades\Route;
use Modules\Telematics\Http\Controllers\TelematicsController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('telematics', TelematicsController::class)->only('index')->names('telematics');
});
