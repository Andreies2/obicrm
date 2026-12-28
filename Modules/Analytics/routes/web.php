<?php

use Illuminate\Support\Facades\Route;
use Modules\Analytics\Http\Controllers\AnalyticsController;

Route::resource('analytics', AnalyticsController::class)->only('index')->names('analytics');
