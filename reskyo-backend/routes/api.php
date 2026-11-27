<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DispatchController;
use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\LookupController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProneAreaController;
use App\Http\Controllers\Api\NarrativeReportController;
use App\Http\Controllers\Api\IncidentDetailPdfController;
use App\Http\Controllers\Api\ResponderController;
use App\Http\Controllers\Api\SmsInboundController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Sanctum token auth - consumed by the Flutter app)
|--------------------------------------------------------------------------
*/

Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Inbound SMS gateway webhook (Chapter II 2.5.1.16). Protected by the shared
// token configured in SMS_INBOUND_TOKEN rather than a user session.
Route::post('/sms/inbound', [SmsInboundController::class, 'store'])
    ->middleware('throttle:120,1')
    ->name('api.sms.inbound');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->load(['resident', 'volunteerResponder']);
    });

    Route::get('/incident-types', [LookupController::class, 'incidentTypes']);
    Route::get('/barangays', [LookupController::class, 'barangays']);

    Route::get('/prone-areas', ProneAreaController::class);

    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/device-tokens', [AuthController::class, 'storeDeviceToken']);

    Route::get('/incidents', [IncidentController::class, 'index']);
    Route::post('/incidents', [IncidentController::class, 'store']);
    Route::get('/incidents/{incident}', [IncidentController::class, 'show']);
    Route::post('/incidents/{incident}/verify-and-dispatch', [IncidentController::class, 'verifyAndDispatch']);

    // Responder-only functions require an approved volunteer profile.
    Route::middleware('approved.responder')->group(function () {
        Route::get('/dispatches', [DispatchController::class, 'index']);
        Route::patch('/dispatches/{dispatch}', [DispatchController::class, 'update']);
        Route::get('/dispatches/{dispatch}/incident-pdf', IncidentDetailPdfController::class)->name('api.dispatch.incident-pdf');

        Route::get('/dispatches/{dispatch}/reports', [NarrativeReportController::class, 'index']);
        Route::post('/dispatches/{dispatch}/reports', [NarrativeReportController::class, 'store']);
        Route::get('/dispatches/{dispatch}/reports/{report}/download', [NarrativeReportController::class, 'download']);
        Route::delete('/dispatches/{dispatch}/reports/{report}', [NarrativeReportController::class, 'destroy']);

        Route::patch('/responders/me/availability', [ResponderController::class, 'updateAvailability']);
        Route::patch('/responders/me/location', [ResponderController::class, 'updateLocation']);
    });

    Route::get('/notifications', [NotificationController::class, 'index']);
});
