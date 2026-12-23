<?php

use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\DocumentFileController;
use App\Http\Controllers\Api\QualityReportController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\SampleDocumentController;
use Illuminate\Support\Facades\Route;

// The API uses the session (workspace and CSRF protection), so it lives with the web routes.
Route::prefix('api')->group(function (): void {
    Route::get('documents', [DocumentController::class, 'index']);
    Route::post('documents', [DocumentController::class, 'store'])->middleware('throttle:uploads');
    Route::post('sample-document', [SampleDocumentController::class, 'store'])->middleware('throttle:uploads');
    Route::get('quality-report', [QualityReportController::class, 'show']);

    Route::whereUuid('document')->group(function (): void {
        Route::get('documents/{document}', [DocumentController::class, 'show']);
        Route::delete('documents/{document}', [DocumentController::class, 'destroy']);
        Route::get('documents/{document}/file', [DocumentFileController::class, 'show']);
        Route::get('documents/{document}/questions', [QuestionController::class, 'index']);
        Route::post('documents/{document}/questions', [QuestionController::class, 'store'])->middleware('throttle:questions');
    });

    Route::any('{path}', fn () => abort(404))->where('path', '.*');
});

// Every other address is a page of the React app.
Route::view('/{path?}', 'app')->where('path', '.*');
