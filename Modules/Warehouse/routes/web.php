<?php

use Illuminate\Support\Facades\Route;
use Modules\Warehouse\Http\Controllers\WarehouseController;

Route::resource('warehouses', WarehouseController::class)->only('index')->names('warehouse');
