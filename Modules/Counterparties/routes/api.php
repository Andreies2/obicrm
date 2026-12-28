<?php

use Illuminate\Support\Facades\Route;
use Modules\Counterparties\Http\Controllers\CounterpartiesController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('counterparties', CounterpartiesController::class)->only('index')->names('counterparties');
});
