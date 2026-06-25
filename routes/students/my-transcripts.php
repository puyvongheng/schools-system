<?php

use App\Http\Controllers\Educational\Score\TranscriptController;
use Illuminate\Support\Facades\Route;

Route::get('/myTranscript', [TranscriptController::class, 'myTranscript'])
    ->name('transcript.myTranscript');
