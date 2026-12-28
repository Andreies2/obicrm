<?php

use Illuminate\Support\Facades\Route;
use Modules\Studio\Http\Controllers\StudioController;

Route::resource('studios', StudioController::class)->only('index')->names('studio');
