<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FeedbackController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RoadClosureController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Public Auth
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/register', [AuthController::class, 'register']);

// Public Transit, Traffic & Map Information
Route::get('/announcements', [AnnouncementController::class, 'index']);
Route::get('/announcements/{id}', [AnnouncementController::class, 'show']);
Route::get('/announcements/{id}/image', [AnnouncementController::class, 'serveImage']);

Route::get('/road-closures', [RoadClosureController::class, 'index']);
Route::get('/road-closures/{id}', [RoadClosureController::class, 'show']);

Route::get('/stations', [MapController::class, 'stations']);
Route::get('/construction-zones', [MapController::class, 'constructionZones']);
Route::get('/map/locations', [MapController::class, 'locations']);
Route::get('/map/polyline', [MapController::class, 'polyline']);

// Authenticated & Active User Routes
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
    Route::put('/user/profile', [AuthController::class, 'updateProfile']);

    // Resident / Community Feedback & Supporting Photos
    Route::get('/dashboard', [DashboardController::class, 'userStats']);
    Route::get('/my-feedback', [FeedbackController::class, 'myFeedback']);
    Route::get('/feedback', [FeedbackController::class, 'index']);
    Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:feedback');
    Route::get('/feedback/{id}', [FeedbackController::class, 'show']);
    Route::get('/feedback/{id}/responses', [FeedbackController::class, 'responses']);
    Route::get('/supporting-photos/{photoId}', [FeedbackController::class, 'servePhoto']);

    // Administrator Portal Routes
    Route::middleware('admin')->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'adminStats']);

        // Construction Announcements CRUD
        Route::post('/announcements', [AnnouncementController::class, 'store']);
        Route::put('/announcements/{id}', [AnnouncementController::class, 'update']);
        Route::delete('/announcements/{id}', [AnnouncementController::class, 'destroy']);

        // Road Closures CRUD
        Route::post('/road-closures', [RoadClosureController::class, 'store']);
        Route::put('/road-closures/{id}', [RoadClosureController::class, 'update']);
        Route::delete('/road-closures/{id}', [RoadClosureController::class, 'destroy']);

        // Complaint Investigation & Official Responses
        Route::patch('/feedback/{id}/status', [FeedbackController::class, 'updateStatus']);
        Route::post('/feedback/{id}/responses', [FeedbackController::class, 'addResponse']);
        Route::put('/feedback-responses/{responseId}', [FeedbackController::class, 'updateResponse']);

        // User Account Governance
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::patch('/users/{id}/role', [UserController::class, 'assignRole']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
        Route::get('/users/{id}/feedback-count', [UserController::class, 'feedbackCount']);

        // Immutable Audit Reports
        Route::get('/reports', [ReportController::class, 'index']);
        Route::post('/reports', [ReportController::class, 'store']);
        Route::get('/reports/{reportId}', [ReportController::class, 'show']);
    });
});
