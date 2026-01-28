<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\SpecializationController;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

// تسجيل مستخدم جديد
Route::post('/register', [AuthController::class, 'register']);

// تسجيل الدخول
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Protected Routes (Sanctum)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // تسجيل الخروج
    Route::post('/logout', [AuthController::class, 'logout']);

    // بيانات المستخدم الحالي
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    /*
    |------------------------
    | Departments
    |------------------------
    */
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::post('/departments', [DepartmentController::class, 'store']);
    Route::put('/departments/{department}', [DepartmentController::class, 'update']);
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy']);

    /*
    |------------------------
    | Specializations
    |------------------------
    */
    Route::get('/specializations', [SpecializationController::class, 'index']);
    Route::post('/specializations', [SpecializationController::class, 'store']);
    Route::put('/specializations/{specialization}', [SpecializationController::class, 'update']);
    Route::delete('/specializations/{specialization}', [SpecializationController::class, 'destroy']);
    /*
    |------------------------
    | Import (Graduate Data)
    |------------------------
    */
    Route::post('/import/upload', [App\Http\Controllers\Api\ImportController::class, 'upload']);
    Route::post('/import/preview', [App\Http\Controllers\Api\ImportController::class, 'preview']);
    Route::post('/import/execute', [App\Http\Controllers\Api\ImportController::class, 'import']);
});
