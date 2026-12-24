<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CancelPaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PendingFeesReportController;
use App\Http\Controllers\ReminderDraftController;
use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/dashboard', DashboardController::class);
    Route::get('/reports/pending-fees.csv', PendingFeesReportController::class);

    Route::apiResource('students', StudentController::class);
    Route::apiResource('students.payments', PaymentController::class)->only(['index', 'store']);
    Route::post('/payments/{payment}/cancel', CancelPaymentController::class);
    Route::get('/students/{student}/reminder-draft', [ReminderDraftController::class, 'show']);
    Route::post('/students/{student}/reminder-drafts', [ReminderDraftController::class, 'store']);
    Route::post('/reminder-drafts/{draft}/approve', [ReminderDraftController::class, 'approve']);
});
