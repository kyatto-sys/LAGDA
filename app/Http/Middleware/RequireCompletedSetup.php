<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// MIDDLEWARE: THE FIRST-TIME SETUP MUST BE FINISHED.
//
// The setup used to be checked in ONE place — at the login, where a
// student without it was sent to the setup page. That is not a lock: the
// moment they were standing there they could type /dashboard into the
// address bar (or use the back button) and the dashboard answered,
// because the student routes only ever asked "is somebody signed in?"
// and never "has this account finished its setup?".
//
// So the question is asked again on every student page, and the answer
// sends them back to the setup. The setup pages themselves are exempt —
// otherwise the redirect would loop.
class RequireCompletedSetup
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->setup_completed) {
            return redirect()->route('setup.show')->withErrors([
                'setup' => 'Finish your first-time setup before using the panel.',
            ]);
        }

        return $next($request);
    }
}
