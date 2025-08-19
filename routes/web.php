<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExamController;

Route::get('/', function () {
    return redirect()->route('exams.index');
});

Route::prefix('exams')->group(function () {
    Route::get('/', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/create', [ExamController::class, 'create'])->name('exams.create');
    Route::post('/', [ExamController::class, 'store'])->name('exams.store');
    Route::get('/{exam}', [ExamController::class, 'show'])->name('exams.show');
    Route::post('/{exam}/submit', [ExamController::class, 'submit'])->name('exams.submit');
    Route::get('/{exam}/results', [ExamController::class, 'results'])->name('exams.results');
});
