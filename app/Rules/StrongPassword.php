<?php

namespace App\Rules;

use Illuminate\Validation\Rules\Password;

// ONE definition of "strong enough" for every account that sets a password.
//
// A student's first-time setup, the student profile, a password reset, the
// admin account and the guard account all run their password through here,
// so the same password is accepted everywhere and no panel can quietly end
// up weaker than the others.
//
// The rule: at least 8 characters, with a letter, an UPPER and a lower case
// letter, a number, and a symbol — exactly what a student gets when they set
// up their account for the first time — and NO spaces at all.
class StrongPassword
{
    public static function rule(): Password
    {
        return Password::min(8)->letters()->mixedCase()->numbers()->symbols()
            ->rules([new NoSpaces]);
    }

    /** The same rule as a plain string, for places that validate with rules-as-strings. */
    public static function string(): string
    {
        return 'min:8';
    }

    /** The sentence shown under the password box on every page that asks for one. */
    public static function hint(): string
    {
        return 'At least 8 characters, with an uppercase letter, a lowercase letter, a number, and a symbol. Password must not contain spaces.';
    }
}