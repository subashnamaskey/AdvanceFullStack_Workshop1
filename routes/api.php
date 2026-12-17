<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->name('api.')->group(function () {
    Route::apiResource('students', App\Http\Controllers\Api\StudentController::class);
    Route::apiResource('courses', App\Http\Controllers\Api\CourseController::class);
});
