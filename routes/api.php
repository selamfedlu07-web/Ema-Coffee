<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\Auth\ApiAuthController;
use App\Http\Controllers\Api\CoffeeGradingController;
use App\Http\Controllers\Api\CoffeeSampleController;
use App\Http\Controllers\Api\RolePermissionController;
use App\Http\Controllers\Api\UserApiController;
use Illuminate\Support\Facades\Route;

// ══════════════════════════════════════════════════════════════
// PUBLIC ROUTES
// ══════════════════════════════════════════════════════════════

Route::post('/register', [ApiAuthController::class, 'register']);
Route::post('/login', [ApiAuthController::class, 'login']);
Route::post('/forgot-password', [ApiAuthController::class, 'forgotPassword']);
Route::post('/reset-password', [ApiAuthController::class, 'resetPassword']);

// ══════════════════════════════════════════════════════════════
// AUTHENTICATED ROUTES
// ══════════════════════════════════════════════════════════════

Route::middleware(['auth:sanctum'])->group(function () {

    // ── Auth & Profile ─────────────────────────────────────────
    Route::get('/me', [ApiAuthController::class, 'profile']);
    Route::put('/me', [ApiAuthController::class, 'updateProfile']);
    Route::post('/logout', [ApiAuthController::class, 'logout']);
    Route::post('/change-password', [ApiAuthController::class, 'changePassword']);

    // ── Coffee Samples ─────────────────────────────────────────
    Route::get('/coffee-samples/archived', [CoffeeSampleController::class, 'archived']);
    Route::post('/coffee-samples/{id}/restore', [CoffeeSampleController::class, 'restore']);
    Route::delete('/coffee-samples/{id}/force', [CoffeeSampleController::class, 'forceDelete']);
    Route::apiResource('coffee-samples', CoffeeSampleController::class);

    // ── Coffee Gradings ────────────────────────────────────────
    Route::get('/coffee-gradings/summary', [CoffeeGradingController::class, 'summary']);
    Route::get('/coffee-gradings/archived', [CoffeeGradingController::class, 'archived']);
    Route::post('/coffee-gradings/{id}/restore', [CoffeeGradingController::class, 'restore']);
    Route::delete('/coffee-gradings/{id}/force', [CoffeeGradingController::class, 'forceDelete']);
    Route::apiResource('coffee-gradings', CoffeeGradingController::class)->except(['update']);

    // ── Activity Logs ──────────────────────────────────────────
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:activity_logs.view');
    Route::get('/activity-logs/me', [ActivityLogController::class, 'myLogs']);
    Route::get('/activity-logs/{activityLog}', [ActivityLogController::class, 'show'])->middleware('permission:activity_logs.view');

    // ══════════════════════════════════════════════════════════
    // ADMIN/SUPERADMIN ONLY ROUTES
    // ══════════════════════════════════════════════════════════

    Route::middleware(['role:superadmin|admin'])->group(function () {

        // ── User Management ────────────────────────────────────
        Route::get('/users/archived', [UserApiController::class, 'archived']);
        Route::post('/users/{id}/restore', [UserApiController::class, 'restore']);
        Route::delete('/users/{id}/force', [UserApiController::class, 'forceDelete']);
        Route::apiResource('users', UserApiController::class);

        // ── Roles & Permissions ────────────────────────────────
        Route::prefix('roles')->group(function () {
            Route::get('/archived', [RolePermissionController::class, 'archivedRoles']);
            Route::post('/{id}/restore', [RolePermissionController::class, 'restoreRole']);
            Route::delete('/{id}/force', [RolePermissionController::class, 'forceDeleteRole']);
            Route::get('/', [RolePermissionController::class, 'indexRoles']);
            Route::post('/', [RolePermissionController::class, 'storeRole']);
            Route::put('/{role}', [RolePermissionController::class, 'updateRole']);
            Route::delete('/{role}', [RolePermissionController::class, 'destroyRole']);
        });

        Route::prefix('permissions')->group(function () {
            Route::get('/archived', [RolePermissionController::class, 'archivedPermissions']);
            Route::post('/{id}/restore', [RolePermissionController::class, 'restorePermission']);
            Route::delete('/{id}/force', [RolePermissionController::class, 'forceDeletePermission']);
            Route::get('/', [RolePermissionController::class, 'indexPermissions']);
            Route::post('/', [RolePermissionController::class, 'storePermission']);
            Route::delete('/{permission}', [RolePermissionController::class, 'destroyPermission']);
        });

        Route::post('/users/{user}/assign-roles', [RolePermissionController::class, 'assignRole']);
        Route::post('/users/{user}/assign-permissions', [RolePermissionController::class, 'assignPermission']);
    });
});
