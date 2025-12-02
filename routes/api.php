<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Owner\PropertyController;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Controllers\Api\PropertySearchController;
use App\Http\Controllers\Api\Admin\AlertController;
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user',   [AuthController::class, 'me']);
    Route::post('/logout',[AuthController::class, 'logout']);

    // Example: role-based test endpoints
    Route::get('/student/dashboard', function () {
        if (request()->user()->role !== 'student') {
            abort(403, 'Only students allowed');
        }
        return response()->json(['message' => 'Student dashboard']);
    });

    Route::get('/owner/dashboard', function () {
        if (request()->user()->role !== 'owner') {
            abort(403, 'Only owners allowed');
        }
        return response()->json(['message' => 'Owner dashboard']);
    });

    Route::get('/admin/dashboard', function () {
        if (request()->user()->role !== 'admin') {
            abort(403, 'Only admins allowed');
        }
        return response()->json(['message' => 'Admin dashboard']);
    });
});
// Owner property management routes
Route::middleware(['auth:sanctum', RoleMiddleware::class . ':owner'])->prefix('owner')->group(function () {
    Route::get('/properties', [PropertyController::class, 'index']);
    Route::post('/properties', [PropertyController::class, 'store']);
    Route::get('/properties/{id}', [PropertyController::class, 'show']);
    Route::put('/properties/{id}', [PropertyController::class, 'update']);
    Route::patch('/properties/{id}', [PropertyController::class, 'update']);
    Route::delete('/properties/{id}', [PropertyController::class, 'destroy']);

    // photos
    Route::post('/properties/{id}/photos', [PropertyController::class, 'uploadPhotos']);
    Route::delete('/properties/{propertyId}/photos/{photoId}', [PropertyController::class, 'deletePhoto']);

    // availability
    Route::patch('/properties/{id}/availability', [PropertyController::class, 'setAvailability']);
});
// Public property search route
Route::get('/properties', [PropertySearchController::class, 'index']);


Route::middleware(['auth:sanctum', RoleMiddleware::class . ':admin'])->prefix('admin')->group(function () {
    // existing admin routes...
    Route::get('/alerts', [AlertController::class, 'index']);
    Route::get('/alerts/{id}', [AlertController::class, 'show']);
    Route::post('/alerts/{id}/action', [AlertController::class, 'action']);
});