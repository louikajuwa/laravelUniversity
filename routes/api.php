<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\University\CandidateController;
use App\Http\Controllers\University\DashboardController;
use App\Http\Controllers\University\QuestionController;
use App\Http\Controllers\University\QuizController;
use App\Http\Controllers\University\SettingController;
use App\Http\Controllers\University\UserController;
use App\Http\Controllers\University\VerifyController;
use Illuminate\Support\Facades\Route;

// NOTE: this file is mounted under the "web" middleware group with the /api
// prefix (see bootstrap/app.php), so session auth + CSRF apply. All endpoints
// are POST and return the standard JSON envelope.

// --- Public ---
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('verify', [VerifyController::class, 'verify'])->middleware('throttle:30,1');

// --- Authenticated (any role) ---
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('me', [AuthController::class, 'me']);

    // Candidate quiz flow
    Route::prefix('quiz')->group(function () {
        Route::post('session', [QuizController::class, 'session']);
        Route::post('start', [QuizController::class, 'start']);
        Route::post('answer', [QuizController::class, 'answer']);
        Route::post('submit', [QuizController::class, 'submit']);
        Route::post('history', [QuizController::class, 'history']);
        Route::post('certificates', [QuizController::class, 'certificates']);
        Route::post('certificate', [QuizController::class, 'certificate']);
    });
});

// --- Admin only ---
Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    // Questions
    Route::prefix('questions')->group(function () {
        Route::post('list', [QuestionController::class, 'list']);
        Route::post('show', [QuestionController::class, 'show']);
        Route::post('create', [QuestionController::class, 'store']);
        Route::post('update', [QuestionController::class, 'update']);
        Route::post('delete', [QuestionController::class, 'destroy']);
        Route::post('bulk', [QuestionController::class, 'bulk']);
        Route::post('upload-image', [QuestionController::class, 'uploadImage']);
        Route::post('categories', [QuestionController::class, 'categories']);
    });

    // Candidates
    Route::prefix('candidates')->group(function () {
        Route::post('list', [CandidateController::class, 'list']);
        Route::post('reset', [CandidateController::class, 'reset']);
        Route::post('export', [CandidateController::class, 'export']);
    });

    // Users
    Route::prefix('users')->group(function () {
        Route::post('list', [UserController::class, 'list']);
        Route::post('create', [UserController::class, 'create']);
        Route::post('update', [UserController::class, 'update']);
        Route::post('toggle-active', [UserController::class, 'toggleActive']);
        Route::post('reset-password', [UserController::class, 'resetPassword']);
    });

    // Settings
    Route::post('settings/get', [SettingController::class, 'get']);
    Route::post('settings/update', [SettingController::class, 'update']);

    // Dashboard / reports
    Route::post('stats', [DashboardController::class, 'stats']);
    Route::post('audit/list', [DashboardController::class, 'auditList']);
});
