<?php

use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\FeedbackReportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\RoadClosureController;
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

// Project information that visitors can read without an account
Route::get('/announcements', [AnnouncementController::class, 'index']);
Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->whereNumber('announcement');
Route::get('/road-closures', [RoadClosureController::class, 'index']);
Route::get('/road-closures/{roadClosure}', [RoadClosureController::class, 'show'])->whereNumber('roadClosure');
Route::get('/stations', [MapController::class, 'stations']);
Route::get('/construction-zones', [MapController::class, 'constructionZones']);
Route::get('/map/route', [MapController::class, 'route']);

// Changes to project information and saved feedback reports
Route::middleware(['auth:sanctum', 'can:admin'])->group(function () {
    Route::post('/announcements', [AnnouncementController::class, 'store']);
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->whereNumber('announcement');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->whereNumber('announcement');

    Route::post('/road-closures', [RoadClosureController::class, 'store']);
    Route::put('/road-closures/{roadClosure}', [RoadClosureController::class, 'update'])->whereNumber('roadClosure');
    Route::delete('/road-closures/{roadClosure}', [RoadClosureController::class, 'destroy'])->whereNumber('roadClosure');

    Route::get('/admin/reports', [FeedbackReportController::class, 'index']);
    Route::post('/admin/reports', [FeedbackReportController::class, 'store']);
    Route::get('/admin/reports/{feedbackReport}', [FeedbackReportController::class, 'show'])->whereNumber('feedbackReport');
});
