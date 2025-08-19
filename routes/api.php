<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ExamApiController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// API Routes for Exams
Route::prefix('v1')->group(function () {

    // Get exam configuration (educational levels, subjects, etc.)
    Route::get('/exams/config', [ExamApiController::class, 'getExamConfig']);

    // Exam CRUD operations
    Route::apiResource('exams', ExamApiController::class);

    // Additional exam routes
    Route::post('/exams/{exam}/submit', [ExamApiController::class, 'submit']);
    Route::get('/exams/{exam}/results', [ExamApiController::class, 'results']);
});


