<?php

use App\Http\Controllers\SmsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['throttle:api'])->prefix('sms')->group(function () {
    Route::post('/send', [SmsController::class, 'send']);
    Route::post('/schedule', [SmsController::class, 'schedule']);
    Route::get('/', [SmsController::class, 'index']);
    Route::get('/{id}', [SmsController::class, 'show']);
});