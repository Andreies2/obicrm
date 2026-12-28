<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/v1/mcp/{slug}', [\Modules\AiAgents\Http\Controllers\McpServerController::class, 'handle']);

Route::middleware('auth:sanctum')->prefix('v1/1c')->group(function () {
    Route::get('/companies', [\Modules\Billing\Http\Controllers\OneCIntegrationController::class, 'companies']);
    Route::get('/invoices', [\Modules\Billing\Http\Controllers\OneCIntegrationController::class, 'invoices']);
    Route::post('/bank-exchange', [\Modules\Billing\Http\Controllers\OneCIntegrationController::class, 'uploadBankExchange']);
});
Route::prefix('v1/webhooks')->group(function () {
    Route::post('/telegram/{channelId}', [\Modules\Communications\Http\Controllers\WebhookController::class, 'telegram']);
    Route::post('/max/{channelId}', [\Modules\Communications\Http\Controllers\WebhookController::class, 'max']);
    Route::post('/vk/{channelId}', [\Modules\Communications\Http\Controllers\WebhookController::class, 'vk']);
});