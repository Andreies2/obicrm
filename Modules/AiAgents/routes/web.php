<?php

use Illuminate\Support\Facades\Route;
use Modules\AiAgents\Http\Controllers\AiAgentsController;

Route::resource('aiagents', AiAgentsController::class)->only('index')->names('aiagents');
