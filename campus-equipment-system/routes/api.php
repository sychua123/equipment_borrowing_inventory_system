<?php

// Author: Lai Chee Kit
// Web services that Module 4 exposes to the other modules. Every URL here starts with /api.

use App\Http\Controllers\Api\OpenFaultTicketController;
use App\Http\Controllers\Api\BorrowingRecordController;
use App\Http\Controllers\Api\EquipmentStatusController;
use App\Http\Controllers\Api\DamageReportController;
use App\Http\Controllers\Api\EquipmentListController;
use App\Http\Controllers\Api\DamageRepairCompletedController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Api\Module1ApiController;
use Illuminate\Support\Facades\Route;

// throttle:60,1 = at most 60 calls per minute; module.key = the caller must send the shared X-API-KEY
Route::middleware(['throttle:60,1', 'module.key'])->group(function () {
    // Module 4 API
    Route::get('/m4/equipment/{equipmentId}/open-fault-tickets', OpenFaultTicketController::class)
        ->name('api.m4.open-fault-tickets');

    // Module 2 APIs consumed by Module 4
    Route::get('/m2/borrowing-records', [BorrowingRecordController::class, 'borrowingRecords'])
        ->name('api.m2.borrowing-records');

    Route::get('/m2/overdue-records', [BorrowingRecordController::class, 'overdueRecords'])
        ->name('api.m2.overdue-records');
    
    // Module 2 API: Receive completed repair costs from Module 3
    Route::post('/m2/damage-repair-completed', [DamageRepairCompletedController::class, 'store'])
        ->name('api.m2.damage-repair-completed');

    // Module 1 APIs
    Route::get('/m1/equipment', [EquipmentListController::class, 'index'])
        ->name('api.m1.equipment.index');
    Route::get('/m1/equipment/{id}', [Module1ApiController::class, 'show'])
        ->whereNumber('id')
        ->name('api.m1.equipment.show');
    Route::get('/m1/stock-summary', [Module1ApiController::class, 'stockSummary'])
        ->name('api.m1.stock-summary');
    Route::patch('/m1/equipment/{equipmentId}/status', [EquipmentStatusController::class, 'update'])
        ->name('api.m1.equipment.update-status');

    // Module 3 API: receive damage reports from Module 2
    Route::post('/m3/damage-reports', [DamageReportController::class, 'store'])
        ->name('api.m3.damage-reports.store');
});

// Stripe Webhook: Receive payment events from Stripe
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('stripe.webhook');
