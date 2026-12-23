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
    Route::get('/books/{book}', [BookController::class, 'show']);
    Route::post('/books', [BookController::class, 'store']);
    Route::put('/books/{book}', [BookController::class, 'update']);
    Route::delete('/books/{book}', [BookController::class, 'destroy']);
    Route::post('/books/{book}/loans/{loan}/return', [BookController::class, 'returnLoan']);
    Route::post('/members', [MemberController::class, 'store']);
    Route::get('/members', [MemberController::class, 'index']);
    Route::get('/members/{member}', [MemberController::class, 'show']);
    Route::put('/members/{member}', [MemberController::class, 'update']);
    Route::post('/members/{member}/loans', [MemberController::class, 'assignBooks']);
    Route::delete('/members/{member}', [MemberController::class, 'destroy']);
    Route::get('/classes', [SchoolClassController::class, 'index']);
    Route::get('/classes/{schoolClass}/students', [SchoolClassController::class, 'students']);
    Route::post('/classes', [SchoolClassController::class, 'store']);
    Route::put('/classes/{schoolClass}', [SchoolClassController::class, 'update']);
    Route::delete('/classes/{schoolClass}', [SchoolClassController::class, 'destroy']);
});
