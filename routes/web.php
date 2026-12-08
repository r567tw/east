<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShortRedirectController;
use Illuminate\Support\Facades\Route;

// Short URL redirect routes
Route::domain('s.r567tw.cc')
    ->get('/', fn () => redirect()->away('https://project.r567tw.cc'));

Route::domain('s.r567tw.cc')
    ->get('/{code}', [ShortRedirectController::class, 'redirect'])
    ->name('short.public');

Route::get('/', [HomeController::class, 'home'])->name('home');

// Present routes
Route::get('present', [HomeController::class, 'present'])->name('present');

// Swagger UI routes
Route::get('swagger', [HomeController::class, 'swagger'])->name('swagger.ui');
