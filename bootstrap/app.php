<?php

use App\Http\Middleware\EnsureEmailIsVerified;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render terminates TLS at its proxy; trust it so generated URLs are https (docs/arhitectura.md §2).
        // X-Forwarded-Host is deliberately not trusted: a spoofed host would poison links in emails.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Sanctum SPA authentication: session cookie + CSRF for requests from the app's own origin.
        $middleware->statefulApi();

        $middleware->alias(['verified' => EnsureEmailIsVerified::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // SMTP errors often quote the recipient address: log only a code (CLAUDE.md §6).
        $exceptions->report(function (TransportExceptionInterface $e): false {
            Log::error('mail.transport_failed', ['exception' => $e::class, 'code' => $e->getCode()]);

            return false;
        });

        // Postgres errors may quote the failing row ("Failing row contains ..."): log only the SQLSTATE
        // (CLAUDE.md §6). Bindings are masked as well (config/database.php).
        $exceptions->report(function (QueryException $e): false {
            Log::error('db.query_failed', ['sqlstate' => $e->getCode()]);

            return false;
        });

        // Uniform API error shape: { "message": "...", "errors": { ... } } (CLAUDE.md §4), in Romanian.
        $exceptions->render(function (AuthenticationException $e, Request $request): ?JsonResponse {
            if (! $request->is('api', 'api/*')) {
                return null;
            }

            return new JsonResponse(['message' => __('errors.unauthenticated'), 'errors' => new stdClass], 401);
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request): ?JsonResponse {
            if (! $request->is('api', 'api/*')) {
                return null;
            }

            $status = $e->getStatusCode();
            $headers = $e->getHeaders();

            $message = match ($status) {
                403 => __('errors.forbidden'),
                404 => __('errors.not_found'),
                405 => __('errors.method_not_allowed'),
                419 => __('errors.csrf_mismatch'),
                429 => __('errors.too_many_requests', ['seconds' => $headers['Retry-After'] ?? 60]),
                default => __('errors.generic'),
            };

            return new JsonResponse(['message' => $message, 'errors' => new stdClass], $status, $headers);
        });

        // Anything unexpected on /api: uniform 500 without internals (details stay visible with APP_DEBUG=true).
        $exceptions->render(function (Throwable $e, Request $request): ?JsonResponse {
            if (! $request->is('api', 'api/*') || config('app.debug')
                || $e instanceof ValidationException || $e instanceof HttpResponseException
                || $e instanceof HttpExceptionInterface || $e instanceof AuthenticationException) {
                return null;
            }

            return new JsonResponse(['message' => __('errors.generic'), 'errors' => new stdClass], 500);
        });
    })->create();
