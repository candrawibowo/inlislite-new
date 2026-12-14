<?php

use App\Http\Controllers\Api\V2\OaiPmhController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::match(['get', 'post'], '/oai', [OaiPmhController::class, 'handle'])->middleware('throttle:60,1');
