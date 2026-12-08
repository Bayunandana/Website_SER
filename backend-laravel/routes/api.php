<?php

use App\Http\Controllers\Api\BatchEvaluationController;
use App\Http\Controllers\Api\EmotionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/models', [EmotionController::class, 'availableModels']);
Route::post('/predict-emotion', [EmotionController::class, 'predict']);
Route::post('/evaluate-dataset', [EmotionController::class, 'evaluateBatch']);
Route::post('/batch-evaluations', [BatchEvaluationController::class, 'store']);
