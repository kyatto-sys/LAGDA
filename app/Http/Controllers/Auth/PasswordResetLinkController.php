<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// CONTROLLER NG FORGOT PASSWORD — galing sa Breeze (may dagdag na check natin).
// Dito nagta-type ang estudyante ng email O SR code, at magpapadala ang
// sistema ng reset link sa kanilang GSuite email.
class PasswordResetLinkController extends Controller
{
    // Ipakita ang forgot-password form.
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    // AKSIYON: magpadala ng reset link (tumatanggap ng email O sr_code).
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
