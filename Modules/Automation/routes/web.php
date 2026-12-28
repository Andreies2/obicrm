<?php

use Illuminate\Support\Facades\Route;
use Modules\Automation\Http\Controllers\AutomationController;

Route::resource('automations', AutomationController::class)->only('index')->names('automation');
