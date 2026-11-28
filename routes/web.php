<?php

use Illuminate\Support\Facades\Route;

// SPA catch-all: every path except /api, /sanctum and /up renders the React shell.
Route::view('/{path?}', 'app')
    ->where('path', '^(?!(api|sanctum|up)(/|$)).*$')
    ->name('spa');
