<?php

use App\Http\Controllers\Api\AirQualityController;
use App\Http\Controllers\Api\AstroController;
use App\Http\Controllers\Api\BibleDailyVerseController;
use App\Http\Controllers\Api\JWTAuthController;
use App\Http\Controllers\Api\LineWebhookController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\ShortUrlController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;

// Authentication Routes
Route::post('me', [JWTAuthController::class, 'me'])->middleware('jwt.auth');
Route::post('login', [JWTAuthController::class, 'login'])->middleware('throttle:api-login');
Route::post('refresh', [JWTAuthController::class, 'refresh'])->middleware('jwt.auth');
Route::post('logout', [JWTAuthController::class, 'logout'])->middleware('jwt.auth');

// Line Services
Route::post('line/webhook', [LineWebhookController::class, 'handle'])->name('line.webhook')->middleware('line.webhook');

// Production Useful Routes
Route::get('air-quality', [AirQualityController::class, 'index'])->name('air.quality')->middleware('throttle:30,1');
Route::get('weather/{name}', [WeatherController::class, 'index'])->name('weather.info')->middleware('throttle:30,1');
Route::get('astro/{name}', [AstroController::class, 'show'])->name('astro.show')->middleware('throttle:30,1');
Route::get('bible-daily-verse', [BibleDailyVerseController::class, 'index'])->name('bible.daily.verse')->middleware('throttle:60,1');

// Short URL Routes
Route::apiResource('short-url', ShortUrlController::class)->only(['index', 'store', 'destroy'])->middleware(['jwt.auth', 'throttle:30,1']);
Route::patch('short-url/{short_url}', [ShortUrlController::class, 'update'])->name('short-url.update')->middleware(['jwt.auth', 'throttle:30,1']);
Route::get('bookmarks', [ShortUrlController::class, 'bookmarks'])->name('bookmarks.index')->middleware(['jwt.auth', 'throttle:30,1']);

Route::apiResource('tasks', TaskController::class)->middleware(['jwt.auth', 'throttle:30,1']);

// For Line Bot Custom Integration
Route::post('get-our-location', [LocationController::class, 'getOurLocation'])->name('get.our.location')->middleware(['throttle:10,1']);
Route::post('set-our-location', [LocationController::class, 'setOurLocation'])->name('set.our.location')->middleware(['jwt.auth', 'throttle:api']);
