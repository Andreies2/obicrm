<?php

use Illuminate\Support\Facades\Route;
use Modules\Orders\Http\Controllers\OrdersController;

Route::resource('orders', OrdersController::class)->only('index')->names('orders');
