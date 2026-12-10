<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\V1\ClientsController;
use App\Http\Controllers\Api\V1\FactureController;
use App\Http\Controllers\Api\V1\PaymentsController;
use App\Http\Controllers\Api\V1\ReservationsController;
use App\Http\Controllers\Api\V1\RoomsController;
use App\Http\Controllers\Api\V1\RoomTypesController;
use App\Http\Controllers\Api\V1\UsersController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

Route::post('/reset-password', [AuthController::class, 'ForgetPassword'])->middleware('throttle:6,1');
Route::post('/reset-password/confirm', [AuthController::class, 'ResetPassword']);

Route::post('/verify-email', [AuthController::class, 'verifyEmail'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::prefix('v1')->group(function () {
    Route::apiResource('users', UsersController::class);
    Route::apiResource('clients', ClientsController::class);
    Route::apiResource('rooms', RoomsController::class);
    Route::apiResource('room-type', RoomTypesController::class);
    Route::apiResource('reservation', ReservationsController::class);
    Route::apiResource('payments', PaymentsController::class);
    Route::apiResource('facture', FactureController::class);
});
