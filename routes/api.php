<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::apiResource('products', App\Http\Controllers\Api\ProductController::class)
    ->middleware('auth:sanctum');

Route::apiResource('orders', App\Http\Controllers\Api\OrderController::class)
    ->only(['index', 'show', 'store'])
    ->middleware('auth:sanctum');

Route::apiResource('customers', App\Http\Controllers\Api\CustomerController::class)
    ->middleware('auth:sanctum');

Route::post('/login', [App\Http\Controllers\Api\AuthController::class, 'login'])
    ->middleware('throttle:5,1'); // 5 tentativas por minuto: freia força bruta
Route::post('/logout', [App\Http\Controllers\Api\AuthController::class, 'logout'])
    ->middleware('auth:sanctum');

Route::apiResource('users', App\Http\Controllers\Api\UserController::class)
    ->middleware('auth:sanctum');
