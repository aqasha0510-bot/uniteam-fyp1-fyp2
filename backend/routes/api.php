<?php

use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeliverableController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProjectController;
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

    // Projects & Members
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::post('/projects/{project}/members', [ProjectController::class, 'addMember']);

    // Deliverables & Revisions (10 MB file cap or external cloud URL)
    Route::get('/projects/{project}/deliverables', [DeliverableController::class, 'index']);
    Route::post('/deliverables', [DeliverableController::class, 'store']);
    Route::post('/deliverables/{deliverable}/revisions', [DeliverableController::class, 'storeRevision']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
});
