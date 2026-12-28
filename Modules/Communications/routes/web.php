<?php

use Illuminate\Support\Facades\Route;
use Modules\Communications\Http\Controllers\CommunicationsController;

Route::resource('communications', CommunicationsController::class)->only('index')->names('communications');
