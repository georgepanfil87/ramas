<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\Auth\ForgotPasswordController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\ResendVerificationController;
use App\Http\Controllers\Api\V1\Auth\ResetPasswordController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\Auth\VerifyEmailController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\FxRateController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\TransactionController;
use App\Http\Middleware\NoStore;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(NoStore::class)->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        // Guests (rate limits: AppServiceProvider::configureRateLimiting).
        Route::post('register', RegisterController::class)->middleware('throttle:register')->name('register');
        Route::post('login', [SessionController::class, 'store'])->middleware('throttle:login')->name('login');
        Route::get('email/verify/{id}/{hash}', VerifyEmailController::class)
            ->middleware('throttle:6,1')
            ->name('verification.verify');
        Route::post('email/resend', ResendVerificationController::class)
            ->middleware('throttle:verification-resend')
            ->name('verification.resend');
        Route::post('password/forgot', ForgotPasswordController::class)
            ->middleware('throttle:password-forgot')
            ->name('password.forgot');
        Route::post('password/reset', ResetPasswordController::class)
            ->middleware('throttle:password-reset')
            ->name('password.reset');

        // Authenticated, verified or not.
        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
        });
    });

    // Protected routes: authenticated and verified. Module endpoints are added here.
    Route::middleware(['auth:sanctum', 'verified'])->group(function (): void {
        Route::get('auth/me', MeController::class)->name('auth.me');
        Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');

        // Accounts and categories (M2/3): archived instead of deleted once used.
        foreach (['accounts' => AccountController::class, 'categories' => CategoryController::class] as $path => $controller) {
            Route::get($path, [$controller, 'index'])->name("{$path}.index");
            Route::post($path, [$controller, 'store'])->name("{$path}.store");
            Route::get("{$path}/{id}", [$controller, 'show'])->name("{$path}.show");
            Route::patch("{$path}/{id}", [$controller, 'update'])->name("{$path}.update");
            Route::delete("{$path}/{id}", [$controller, 'destroy'])->name("{$path}.destroy");
            Route::post("{$path}/{id}/archive", [$controller, 'archive'])->name("{$path}.archive");
            Route::post("{$path}/{id}/restore", [$controller, 'restore'])->name("{$path}.restore");
        }

        // Transactions (M2/4): income, expense and transfer; FX at save time (docs/domeniu.md §2).
        Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
        Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');
        Route::get('transactions/{id}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::patch('transactions/{id}', [TransactionController::class, 'update'])->name('transactions.update');
        Route::delete('transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

        // The rate a transaction would get (M2/5: T4 prefills the received amount).
        Route::get('fx/rate', FxRateController::class)->name('fx.rate');
    });
});

// Unknown /api/* paths, for every HTTP method: uniform JSON 404 (rendered in bootstrap/app.php).
// Route::fallback() only registers GET, so PATCH/POST/DELETE on unknown paths would answer 405.
Route::any('{fallbackPlaceholder}', function (): never {
    abort(404);
})->where('fallbackPlaceholder', '.*')->fallback();
