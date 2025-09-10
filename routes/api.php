<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('register', [App\Http\Controllers\Api\v1\AuthController::class, 'register']);
    Route::post('login', [App\Http\Controllers\Api\v1\AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('user', [App\Http\Controllers\Api\v1\AuthController::class, 'user']);
        Route::post('logout', [App\Http\Controllers\Api\v1\AuthController::class, 'logout']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::prefix('users')
            ->group(function () {
                Route::get('/', [App\Http\Controllers\Api\v1\UserController::class, 'index']);
                Route::get('{id}', [App\Http\Controllers\Api\v1\UserController::class, 'show']);
                Route::put('{id}', [App\Http\Controllers\Api\v1\UserController::class, 'update']);
            });

        Route::prefix('projects')
            ->group(function () {
                Route::get('/', [App\Http\Controllers\Api\v1\ProjectController::class, 'index']);
                Route::post('/', [App\Http\Controllers\Api\v1\ProjectController::class, 'store']);
                Route::get('{id}', [App\Http\Controllers\Api\v1\ProjectController::class, 'show']);
                Route::put('{id}', [App\Http\Controllers\Api\v1\ProjectController::class, 'update']);
                Route::delete('{id}', [App\Http\Controllers\Api\v1\ProjectController::class, 'destroy']);
            });

        Route::prefix('tasks')->group(function () {
            Route::get('/', [App\Http\Controllers\Api\v1\TaskController::class, 'index']);
            Route::post('/', [App\Http\Controllers\Api\v1\TaskController::class, 'store']);
            Route::get('{id}', [App\Http\Controllers\Api\v1\TaskController::class, 'show']);
            Route::put('{id}', [App\Http\Controllers\Api\v1\TaskController::class, 'update']);
            Route::delete('{id}', [App\Http\Controllers\Api\v1\TaskController::class, 'destroy']);
        });

        Route::prefix('statistics')->group(function () {
            Route::get('/', [App\Http\Controllers\Api\v1\StatisticsController::class, 'index']);
        });
    });
});
