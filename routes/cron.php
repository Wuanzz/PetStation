<?php

use App\Http\Controllers\CronController;
use App\Http\Middleware\AuthenticateCron;
use Illuminate\Support\Facades\Route;

// Registered by AppServiceProvider outside the web middleware group.
Route::get('/cron/expire-vnpay', [CronController::class, 'expireVnpay'])
    ->middleware([AuthenticateCron::class, 'throttle:cron-expire'])
    ->name('cron.expire-vnpay');
