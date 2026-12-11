<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use Illuminate\Support\Facades\Route;

/*
| CampusEvents REST API (all addresses start with /api)
| Log in with POST /api/login to get a token, then send it on every request:
|   Authorization: Bearer <token>
|   Accept: application/json
*/

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{event}', [EventController::class, 'show'])->whereNumber('event');
    Route::get('/events/{event}/attendance', [EventController::class, 'attendance'])->whereNumber('event');
    Route::post('/events/{event}/scan', [EventController::class, 'scan'])->whereNumber('event')->middleware('throttle:120,1');
    Route::post('/events/{event}/id-check/confirm', [EventController::class, 'confirmId'])->whereNumber('event')->middleware('throttle:120,1');
});
