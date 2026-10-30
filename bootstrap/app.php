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

        // TRUSTED PROXIES: NOT '*' — trusting every caller lets any client
        // send a forged X-Forwarded-For and become a different IP, which
        // defeats every per-IP defence (the login lockout, throttle:login).
        // The framework's TrustProxies middleware reads
        // config('trustedproxy.proxies'), which defaults to off; set
        // TRUSTED_PROXIES in .env ONLY when the app really sits behind a
        // known reverse proxy (see config/trustedproxy.php).
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // JSON FIRST: /api/* (and anything that explicitly asks for JSON)
        // must never be answered with an HTML redirect — a device that
        // cannot follow an HTML error page reads it as a broken endpoint.
        // Returning null hands the exception back to Laravel's default
        // renderer, which answers with the proper JSON status code.
        $htmlOnly = function ($request): bool {
            return ! $request->is('api/*') && ! $request->expectsJson();
        };

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) use ($htmlOnly) {
            // A 419 means a POST arrived with a stale token. (Laravel turns
            // the TokenMismatchException into a plain 419 HttpException
            // before any render callback runs, so the status is what tells
            // them apart here.)
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if (! $htmlOnly($request)) {
                return null;
            }

            // THE SESSION IS ALIVE — only the token in the form that was
            // posted was stale. That is what a double-click on "Sign In"
            // leaves behind, and what a tab left open overnight leaves
            // behind: the person IS signed in, and a dead-end "Session
            // Expired" page is the wrong answer to that. Hand back a
            // fresh token and take them where they were going.
            foreach ([
                'web'   => fn () => route('dashboard', absolute: false),
                'admin' => fn () => route('admin.dashboard', absolute: false),
                'guard' => fn () => route('guard.scan_qr', absolute: false),
            ] as $guard => $home) {
                if (! \Illuminate\Support\Facades\Auth::guard($guard)->check()) {
                    continue;
                }

                $request->session()->regenerateToken();

                $back = $request->headers->get('referer');
                // The host of THIS request, not config('app.url'): the
                // app's own URL is not always the address it is reached
                // at, and a referer from somewhere else is not somewhere
                // we want to send anybody.
                if (! $back || ! str_starts_with($back, $request->getSchemeAndHttpHost())) {
                    $back = $home();
                }

                return redirect($back)->withErrors([
                    'form' => 'That page was open a little too long — it has been refreshed. Please try again.',
                ]);
            }

            // Nobody is signed in: nothing expired, the visitor simply is
            // not signed in. They get the login that fits their corner of
            // the system instead of a page about an expiry they never had.
            $message = 'Please sign in again to continue.';

            if ($request->is('admin/*')) {
                return redirect()->route('admin.login')->withErrors(['email' => $message]);
            }

            if ($request->is('guard/*')) {
                return redirect()->route('guard.login')->withErrors(['email' => $message]);
            }

            return redirect()->route('login')->withErrors(['email' => $message]);
        });

        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, $request) use ($htmlOnly) {
            if (! $htmlOnly($request)) {
                return null;
            }

            return redirect()->to('/')->withErrors(['The uploaded file(s) are too large. Maximum total upload size is ' . ini_get('post_max_size') . '.']);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) use ($htmlOnly) {
            if (! $htmlOnly($request)) {
                return null;
            }

            return redirect()->to('/')->withErrors(['Page not found.']);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException $e, $request) use ($htmlOnly) {
            if (! $htmlOnly($request)) {
                return null;
            }

            return redirect()->to('/')->withErrors(['Invalid request method.']);
        });

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) use ($htmlOnly) {
            if (! $htmlOnly($request)) {
                return null;
            }

            return redirect()->to('/')->withErrors(['Record not found.']);
        });

        $exceptions->render(function (\Illuminate\Database\QueryException $e, $request) use ($htmlOnly) {
            if (! $htmlOnly($request)) {
                return null;
            }

            return redirect()->to('/')->withErrors(['A database error occurred. Please try again.']);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, $request) use ($htmlOnly) {
            if (! $htmlOnly($request)) {
                return null;
            }

            return redirect()->to('/')->withErrors(['Access denied.']);
        });
    })->create();