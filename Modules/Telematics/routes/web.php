<?php

use Illuminate\Support\Facades\Route;
use Modules\Telematics\Http\Controllers\TelematicsController;

Route::resource('telematics', TelematicsController::class)->only('index')->names('telematics');
