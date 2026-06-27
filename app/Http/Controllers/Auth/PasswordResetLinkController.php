<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required'],
        ]);

        $input = $request->input('email');
        $user = User::where('email', $input)->orWhere('sr_code', $input)->first();

        if (!$user) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'We can\'t find a user with that email address or SR code.']);
        }

        try {
            $status = Password::sendResetLink(['email' => $user->email]);

            return $status == Password::RESET_LINK_SENT
                ? back()->with('status', 'Password reset link sent! Please check your GSuite email.')
                : back()->withInput($request->only('email'))
                    ->withErrors(['email' => __($status)]);

        } catch (\Exception $e) {
            return back()->withInput($request->only('email'))
                ->with('error', 'Unable to send reset link. Please try again later or contact the administrator.');
        }
    }
}
