<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReconciliationController;
use App\Http\Controllers\RevenueController;
use Illuminate\Support\Facades\Route;

Route::post('/revenue/import', [RevenueController::class, 'import']);
Route::get('/revenue/reconcile', [ReconciliationController::class, 'reconcile']);
Route::get('/revenue/dashboard', [DashboardController::class, 'dashboard']);
