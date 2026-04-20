<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tenant Module Routes - Versioning
|--------------------------------------------------------------------------
*/

// Version 1 routes
Route::prefix('v1')
    ->middleware(['api'])
    ->group(__DIR__ . '/v1/api.php');

// Version 2 routes (future)
Route::prefix('v2')
    ->middleware(['api'])
    ->group(__DIR__ . '/v2/api.php');