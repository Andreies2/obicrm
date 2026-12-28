<?php

use Illuminate\Support\Facades\Route;
use Modules\Fleet\Http\Controllers\FleetController;

Route::resource('fleets', FleetController::class)->only('index')->names('fleet');
