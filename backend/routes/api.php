<?php

use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FeedbackController;
use App\Models\Feedback;
use App\Models\User;
use Illuminate\Support\Facades\Route;

// Authentication
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
});

// Community Feedback and Business Disruption Reporting (CB01 to CB07)
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/feedback', [FeedbackController::class, 'index']);
    Route::post('/feedback', [FeedbackController::class, 'store']);
    Route::get('/feedback/{feedback}', [FeedbackController::class, 'show'])->whereNumber('feedback');
    Route::get('/feedback/{feedback}/responses', [FeedbackController::class, 'responses'])->whereNumber('feedback');

    Route::prefix('admin')->middleware('can:manage,'.Feedback::class)->group(function () {
        Route::get('/feedback', [AdminFeedbackController::class, 'index']);
        Route::patch('/feedback/{feedback}/status', [AdminFeedbackController::class, 'updateStatus'])->whereNumber('feedback');
        Route::post('/feedback/{feedback}/responses', [AdminFeedbackController::class, 'storeResponse'])->whereNumber('feedback');
        Route::put('/feedback-responses/{feedbackResponse}', [AdminFeedbackController::class, 'updateResponse'])->whereNumber('feedbackResponse');
    });
});

// User account management
Route::prefix('admin')->middleware(['auth:sanctum', 'can:viewAny,'.User::class])->group(function () {
    Route::get('/users', [AdminUserController::class, 'index']);
    Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->whereNumber('user');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->whereNumber('user');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->whereNumber('user');
});
