<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\OrganizationController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\ServiceController;
use App\Http\Controllers\API\BookingController;
use App\Http\Controllers\API\DashboardController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::middleware('role:super_admin')->group(function () {
        Route::apiResource('organizations', OrganizationController::class);
    });

    Route::middleware('role:super_admin')->group(function () {
        Route::post('/users/org-admin', [UserController::class, 'storeOrgAdmin']);
    });

    Route::middleware('role:org_admin,staff')->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
    });

    Route::middleware('role:org_admin')->group(function () {
        Route::post('/staff', [UserController::class, 'storeStaff']);
    });

    Route::middleware('role:org_admin')->group(function () {
        Route::apiResource('services', ServiceController::class);
    });

    Route::middleware('role:org_admin,staff')->group(function () {
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{booking}', [BookingController::class, 'show']);
        Route::put('/bookings/{booking}', [BookingController::class, 'update']);
    });

    Route::middleware('role:org_admin')->group(function () {
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::delete('/bookings/{booking}', [BookingController::class, 'destroy']);
    });
});
