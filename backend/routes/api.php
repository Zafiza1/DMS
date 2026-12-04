<?php

use App\Domain\Identity\Http\Controllers\AuthController;
use App\Domain\Requests\Http\Controllers\DistributionRequestController;
use App\Domain\Requests\Models\RequestType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    Route::get('/request-types', function (Request $request) {
        return RequestType::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'requires_business_ref']);
    });

    Route::get('/requests', [DistributionRequestController::class, 'index']);
    Route::post('/requests', [DistributionRequestController::class, 'store']);
    Route::get('/requests/{distributionRequest}', [DistributionRequestController::class, 'show']);
    Route::match(['patch', 'put'], '/requests/{distributionRequest}', [DistributionRequestController::class, 'update']);
    Route::post('/requests/{distributionRequest}/submit', [DistributionRequestController::class, 'submit']);
    Route::post('/requests/{distributionRequest}/decide', [DistributionRequestController::class, 'decide']);
    Route::post('/requests/{distributionRequest}/validate', [DistributionRequestController::class, 'validateRequest']);
    Route::post('/requests/{distributionRequest}/emergency-approve', [DistributionRequestController::class, 'emergencyApprove']);
    Route::post('/requests/{distributionRequest}/cancel', [DistributionRequestController::class, 'cancel']);
    Route::get('/requests/attachments/{attachment}/download', [DistributionRequestController::class, 'downloadAttachment'])
        ->name('requests.attachments.download');
});
