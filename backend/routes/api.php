<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/me', fn (Request $request) => response()->json($request->user()));

    Route::get('/activity-logs', [ActivityLogController::class, 'index']);
    Route::match(['put', 'patch', 'delete'], '/activity-logs/{id}', [ActivityLogController::class, 'blockedMutation']);

    Route::post('/tasks', [\App\Http\Controllers\Api\TaskController::class, 'store']);
    Route::post('/tasks/{task}/acknowledge', [\App\Http\Controllers\Api\TaskController::class, 'acknowledge']);
    Route::patch('/tasks/{task}/status', [\App\Http\Controllers\Api\TaskController::class, 'updateStatus']);
});
