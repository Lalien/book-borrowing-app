<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SchoolClassController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', DashboardController::class);

Route::post('/books', [BookController::class, 'store']);
Route::post('/members', [MemberController::class, 'store']);
Route::post('/classes', [SchoolClassController::class, 'store']);
