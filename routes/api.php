<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HoroscopeController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    Route::get('/health', [HoroscopeController::class, 'getHealth']);
    Route::get('/horoscope-main', [HoroscopeController::class, 'getMain']);
    Route::get('/horoscope', [HoroscopeController::class, 'getOption']);
});
