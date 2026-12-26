<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UpdateController;

Route::get('/', function () {
    return view('welcome');
});

// Routes for the update system
Route::middleware('auth')->group(function () {
    Route::get('/update/check', [UpdateController::class, 'check'])->name('update.check');
    Route::post('/update/run', [UpdateController::class, 'update'])->name('update.run');
});
