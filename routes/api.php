<?php

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Endpoints are added module by module.
});

// Unknown /api/* paths: uniform JSON 404 (rendered in bootstrap/app.php).
Route::fallback(function (): never {
    abort(404);
});
