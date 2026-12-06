<?php

use App\Http\Controllers\DokuPaymentController;
use Illuminate\Support\Facades\Route;

Route::post('/doku/notification', [DokuPaymentController::class, 'notification'])
    ->name('doku.notification');
