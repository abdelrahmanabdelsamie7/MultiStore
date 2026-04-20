<?php

use Illuminate\Support\Facades\Route;
use Modules\Tenant\Controllers\{TenantController, TenantDomainController, TenantUserController};

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->group(function () {
    
    // =============================================
    // Admin Routes (Super Admin only)
    // =============================================

    Route::middleware(['super_admin'])->prefix('admin')->group(function () {
        // Tenant management
        Route::get('/tenants', [TenantController::class, 'index']);
        Route::post('/tenants', [TenantController::class, 'store']);
        Route::delete('/tenants/{id}', [TenantController::class, 'destroy']);
    });

    // =============================================
    // Tenant Routes (Require tenant identification)
    // =============================================
    Route::middleware(['tenant'])->prefix('tenant')->group(function () {

        // Tenant info
        Route::get('/', [TenantController::class, 'show']);
        Route::put('/', [TenantController::class, 'update']);
        Route::put('/settings', [TenantController::class, 'updateSettings']);
        Route::get('/settings', [TenantController::class, 'getSettings']);
        Route::get('/statistics', [TenantController::class, 'statistics']);
        Route::get('/plan', [TenantController::class, 'getPlanDetails']);

        // Domain management
        Route::prefix('domains')->group(function () {
            Route::get('/', [TenantDomainController::class, 'getDomains']);
            Route::post('/', [TenantDomainController::class, 'addDomain']);
            Route::delete('/{domain}', [TenantDomainController::class, 'removeDomain']);
            Route::put('/{domain}/primary', [TenantDomainController::class, 'setPrimaryDomain']);
            Route::post('/{domain}/verify', [TenantDomainController::class, 'verifyDomain']);
        });

        // User management
        Route::prefix('users')->group(function () {
            Route::get('/', [TenantUserController::class, 'getUsers']);
            Route::get('/statistics', [TenantUserController::class, 'getUserStatistics']);
            Route::get('/{userId}', [TenantUserController::class, 'getUser']);
            Route::post('/', [TenantUserController::class, 'addUser']);
            Route::post('/create', [TenantUserController::class, 'createAndAddUser']);
            Route::delete('/{userId}', [TenantUserController::class, 'removeUser']);
            Route::put('/{userId}/role', [TenantUserController::class, 'updateUserRole']);
        });
    });
});
