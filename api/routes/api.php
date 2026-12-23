<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SchoolClassController;
use Illuminate\Support\Facades\Route;

// 5 attempts a minute per IP, to slow down password guessing.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Everything else needs a token from /login (Authorization: Bearer ...).
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', DashboardController::class);

    Route::get('/books', [BookController::class, 'index']);
    Route::post('/books', [BookController::class, 'store']);
    Route::post('/members', [MemberController::class, 'store']);
    Route::get('/classes', [SchoolClassController::class, 'index']);
    Route::get('/classes/{schoolClass}/students', [SchoolClassController::class, 'students']);
    Route::post('/classes', [SchoolClassController::class, 'store']);
});
