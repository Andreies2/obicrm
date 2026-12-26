<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\AuthController;
use App\Events\NewChatMessage;
use Illuminate\Support\Facades\Auth;

// --- Маршруты аутентификации ---

// Только для гостей (неавторизованных пользователей)
Route::middleware('guest')->group(function () {
    Route::get('register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});

// Только для авторизованных пользователей
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Маршруты для системы обновлений
    Route::get('/update/check', [UpdateController::class, 'check'])->name('update.check');
    Route::post('/update/run', [UpdateController::class, 'update'])->name('update.run');
});


// --- Главная страница ---
Route::get('/', function () {
    return view('welcome');
});


// Тестовый маршрут для отправки сообщения
Route::get('/send-test-message/{userId}/{message}', function ($userId, $message) {
    NewChatMessage::dispatch($message, $userId);
    return "Сообщение '{$message}' отправлено пользователю с ID {$userId}";
});
