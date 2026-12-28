<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InstallController;
use App\Events\NewChatMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

Route::middleware('installer')->group(function () {
    Route::get('/install', [InstallController::class, 'showStep1']);
    Route::post('/install/step2', [InstallController::class, 'showStep2']);
    Route::post('/install/step3', [InstallController::class, 'showStep3']);
    Route::post('/install/finish', [InstallController::class, 'finish']);
});


// --- Маршруты аутентификации ---

// Только для гостей (неавторизованных пользователей)
Route::middleware('guest')->group(function () {
    Route::get('register', [AuthController::class, 'showRegistrationForm'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});

// Email verification
Route::get('/email/verify', function () {
    return view('auth.verify-email');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    return redirect('/');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', 'verification-link-sent');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');


// Только для авторизованных пользователей
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // Маршруты для системы обновлений
    Route::get('/update/check', [UpdateController::class, 'check'])->name('update.check');
    Route::post('/update/run', [UpdateController::class, 'update'])->name('update.run');
    
    // --- Главная страница ---
    Route::get('/', function () {
        return view('welcome');
    });
});


// Тестовый маршрут для отправки сообщения
Route::get('/send-test-message/{userId}/{message}', function ($userId, $message) {
    NewChatMessage::dispatch($message, $userId);
    return "Сообщение '{$message}' отправлено пользователю с ID {$userId}";
});

Route::get('/realtime/pulse', fn () => response()->json(\Illuminate\Support\Facades\Cache::get('obicrm_realtime_last', ['tick' => 0])));
