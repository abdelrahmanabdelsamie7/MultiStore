<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Version 2 Routes
|--------------------------------------------------------------------------
| TODO: Add v2 routes when needed
*/

Route::group([], function () {
    Route::get('/status', function () {
        return response()->json(['message' => 'API Version 2']);
    });
});