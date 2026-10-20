<?php

// ============================================================
// BOOTSTRAP/APP — the "starting point" of the entire application.
// Here is where the following are set up:
// 1. ALIASES of our middleware — this is where the names
//    of 'auth.admin', 'auth.guard', 'inactivity', and 'yolo.token'
//    are created for use in routes.
// 2. API throttling — 60 requests per minute on the API (to keep
//    the server from being flooded with requests).
// 3. CUSTOM ERROR HANDLING — instead of a plain error page, the
//    common errors (large file, 404, DB error, etc.) are
//    given a friendly message that redirects back to the home page.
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
            'setup.completed' => \App\Http\Middleware\RequireCompletedSetup::class,
            'yolo.token' => \App\Http\Middleware\EnsureYoloApiToken::class,
        ]);

        $middleware->api(prepend: [
            \Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\InjectFullRefresh::class,
        ]);

        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            // A 419 means a POST arrived with a stale token. (Laravel turns
            // the TokenMismatchException into a plain 419 HttpException
            // before any render callback runs, so the status is what tells
            // them apart here.)
            //
            // "Your session has expired" is only TRUE for somebody who was
            // signed in. A visitor who never was — the registration form
            // posted without a session, a tab left open overnight — is not
            // losing anything: they are simply not signed in, and a dead
            // end about an expiry they never had is the wrong door. They
            // get the login that fits their corner of the system instead.
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if (\Illuminate\Support\Facades\Auth::guard('web')->check()) {
                return null;   // the 419 page, as it was
            }

            $message = 'Please sign in again to continue.';

            if ($request->is('admin/*')) {
                return redirect()->route('admin.login')->withErrors(['email' => $message]);
            }

            if ($request->is('guard/*')) {
                return redirect()->route('guard.login')->withErrors(['email' => $message]);
            }

            return redirect()->route('login')->withErrors(['email' => $message]);
        });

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