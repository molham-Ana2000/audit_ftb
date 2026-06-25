<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ExportingController;


Route::middleware(['api.key'])->prefix('export')->name('export.')->group(function () {
    Route::get('audit-categories', [ExportingController::class, 'exportAuditCategories'])->name('audit-categories');
    Route::get('overall-scores', [ExportingController::class, 'exportOverallScores'])->name('overall-scores');
    Route::get('question-results', [ExportingController::class, 'exportQuestionResults'])->name('question-results');
    Route::get('report-categories', [ExportingController::class, 'exportReportCategories'])->name('report-categories');

});
