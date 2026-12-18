<?php

namespace SchantlDev\Pigeon;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use SchantlDev\Pigeon\Http\Controllers\SubscriptionController;

Route::get('api/pigeon/subscription/activate', [SubscriptionController::class, 'activate'])->name('pigeon.subscription.activate');
Route::get('api/pigeon/subscription/deactivate', [SubscriptionController::class, 'cancel'])->name('pigeon.subscription.cancel');
Route::post('api/pigeon/subscription/deactivate-one-click', [SubscriptionController::class, 'cancelOneClick'])
    ->name('pigeon.subscription.cancel-one-click')
    ->withoutMiddleware([PreventRequestForgery::class]);
Route::get('api/pigeon/subscription/manage', [SubscriptionController::class, 'manage'])->name('pigeon.subscription.manage');
