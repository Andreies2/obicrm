<?php

use Illuminate\Support\Facades\Route;
use Modules\Studio\Http\Controllers\StudioController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('studios', StudioController::class)->only('index')->names('studio');
});
