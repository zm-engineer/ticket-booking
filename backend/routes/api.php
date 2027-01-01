<?php

use App\Http\Controllers\HoldController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// The length limit keeps the id inside the range of a SQL Server bigint.
Route::post('/seats/{seat}/hold', [HoldController::class, 'store'])->where('seat', '[0-9]{1,18}');

Route::post('/tickets', [TicketController::class, 'store']);
