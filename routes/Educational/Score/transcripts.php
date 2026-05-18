<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\TranscriptController;

Route::prefix('educational')->name('educational.')->middleware(['auth'])->group(function () {
    Route::get('/transcript', [TranscriptController::class, 'index'])->name('transcript.index')->middleware('can:academic.scores.view');
    Route::get('/transcript/pdf', [TranscriptController::class, 'indexPdf'])->name('transcript.pdf')->middleware('can:academic.scores.view');
    Route::get('/transcript/{id}', [TranscriptController::class, 'show'])->name('transcript.show');
    Route::get('/transcript/{id}/pdf', [TranscriptController::class, 'showPdf'])->name('transcript.show.pdf');
    Route::get('/transcript/{id}/pdf/detail', [TranscriptController::class, 'showPdfDetail'])->name('transcript.show.pdf.detail');
    Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])->name('transcript.myTranscript');
});
