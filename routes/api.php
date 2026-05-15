<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SubscriberController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::post('/notifications/bulk', [NotificationController::class, 'bulk']);
Route::get('/subscribers/{subscriberId}/notifications', [SubscriberController::class, 'notifications']);
