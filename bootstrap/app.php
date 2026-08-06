<?php

// ============================================================
// BOOTSTRAP/APP — ang "pagsisimula" ng buong application.
// Dito naka-setup ang:
// 1. ALIASES ng ating mga middleware — dito nagkakaroon ng pangalan
//    ang 'auth.admin', 'auth.guard', 'inactivity', at 'yolo.token'
//    para magamit sa routes.
// 2. API throttling — 60 requests kada minuto sa API (para hindi
//    mabaha ang server ng requests).
// 3. CUSTOM ERROR HANDLING — sa halip na maliit na error page, ang
//    mga karaniwang error (malaking file, 404, DB error, atbp.) ay
//    may maayos na mensahe na ibinabalik sa home page.
// ============================================================

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.admin' => \App\Http\Middleware\EnsureAdminIsAuthenticated::class,
            'auth.guard' => \App\Http\Middleware\EnsureGuardIsAuthenticated::class,
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'inactivity' => \App\Http\Middleware\CheckStudentInactivity::class,
            'yolo.token' => \App\Http\Middleware\EnsureYoloApiToken::class,
        ]);

        $middleware->api(prepend: [
            \Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e) {
            return redirect()->to('/')->withErrors(['The uploaded file(s) are too large. Maximum total upload size is ' . ini_get('post_max_size') . '.']);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e) {
            return redirect()->to('/')->withErrors(['Page not found.']);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e) {
            return redirect()->to('/')->withErrors(['Invalid request method.']);
        });

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return redirect()->to('/')->withErrors(['Record not found.']);
        });

        $exceptions->render(function (\Illuminate\Database\QueryException $e) {
            return redirect()->to('/')->withErrors(['A database error occurred. Please try again.']);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e) {
            return redirect()->to('/')->withErrors(['Access denied.']);
        });
    })->create();