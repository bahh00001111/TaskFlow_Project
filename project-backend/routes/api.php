<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\TeamController;

// Public Routes (មិនបាច់ Login ក៏អាចចូលបាន)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes (ទាល់តែ Login មាន Token ទើបអាចចូលប្រើបានដោយឆ្លងកាត់ Sanctum Middleware)
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/dashboard/stats', [DashboardController::class, 'index']);
    // Auth Routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Project CRUD Routes
    Route::apiResource('projects', ProjectController::class);

    // Task Nested CRUD Routes (Tasks ស្ថិតក្រោម Projects នីមួយៗ)
    Route::apiResource('projects.tasks', TaskController::class);

    // Manager & Admin routes (សម្រាប់ Features បន្ទាប់ដូចជា Teams / Project Collaboration)
    Route::middleware('role:manager, admin')->group(function () {
        //can add what u want to show in role admin and manager
    });

    //Route for teamController
    Route::get('/teams', [TeamController::class, 'index']);
    Route::post('teams', [TeamController::class, 'store']);
    Route::get('/teams/{team}', [TeamController::class, 'show']);
    Route::post('/teams/{team}/members', [TeamController::class, 'addMember']);
    Route::delete('/teams/{team}/members/{member}', [TeamController::class, 'removeMember']);

    // Admin-only routes (សម្រាប់ Feature 2: Admin Dashboard & User Management)
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/stats', [AdminController::class, 'stats']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::get('/users/{user}', [AdminController::class, 'showUser']);
        Route::patch('/users/{user}/role', [AdminController::class, 'updateRole']);
        Route::patch('/users/{user}/status', [AdminController::class, 'updateStatus']);
    });
});
