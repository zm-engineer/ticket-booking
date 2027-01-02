<?php

use App\Http\Controllers\HoldController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TripSeatController;
use Illuminate\Support\Facades\Route;

// The length limit keeps the ids inside the range of a SQL Server bigint.
Route::pattern('trip', '[0-9]{1,18}');
Route::pattern('seat', '[0-9]{1,18}');

Route::get('/trips', [TripController::class, 'index']);
Route::get('/trips/{trip}/seats', [TripSeatController::class, 'index']);
Route::post('/seats/{seat}/hold', [HoldController::class, 'store']);
Route::post('/tickets', [TicketController::class, 'store']);
