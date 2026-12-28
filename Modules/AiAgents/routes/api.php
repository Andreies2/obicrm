<?php

use Illuminate\Support\Facades\Route;
use Modules\AiAgents\Http\Controllers\AiAgentsController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('aiagents', AiAgentsController::class)->only('index')->names('aiagents');
});
