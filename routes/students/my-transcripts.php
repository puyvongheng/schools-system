<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Educational\Score\TranscriptController;

Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])
    ->name('transcript.myTranscript');
