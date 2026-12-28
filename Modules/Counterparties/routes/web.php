<?php

use Illuminate\Support\Facades\Route;
use Modules\Counterparties\Http\Controllers\CounterpartiesController;

Route::resource('counterparties', CounterpartiesController::class)->only('index')->names('counterparties');
