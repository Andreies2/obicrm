<?php

use Illuminate\Support\Facades\Route;
use Modules\Billing\Http\Controllers\BillingController;

Route::resource('billings', BillingController::class)->only('index')->names('billing');
