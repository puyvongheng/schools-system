<?php

use Illuminate\Support\Facades\Auth;   // ✅ correct
use Illuminate\Support\Facades\Route;

Route::fallback(function () {
    if (Auth::check()) {
        // If logged in → redirect to dashboard
        return redirect()->route('dashboard');
    } else {
        // If not logged in → redirect to welcome
        return redirect()->route('welcome');
    }
});