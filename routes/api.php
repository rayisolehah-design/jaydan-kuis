<?php

use App\Http\Controllers\Api\AiRecommendationController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\RentalController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/equipment', [EquipmentController::class, 'index']);
    Route::post('/equipment', [EquipmentController::class, 'store']);
    Route::patch('/equipment/{equipment}', [EquipmentController::class, 'update']);
    Route::delete('/equipment/{equipment}', [EquipmentController::class, 'destroy']);

    Route::get('/rentals/pending-returns', [RentalController::class, 'pendingReturns']);
    Route::get('/rentals/history', [RentalController::class, 'history']);
    Route::post('/rentals', [RentalController::class, 'store']);
    Route::put('/rentals/{rental}', [RentalController::class, 'update']);
    Route::patch('/rentals/{rental}/status', [RentalController::class, 'status']);
    Route::post('/rentals/ai-recommendation', [AiRecommendationController::class, 'store']);
});
