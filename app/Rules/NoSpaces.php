<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// A password never carries a space — or any other whitespace.
//
// The field itself refuses the character as it is typed, so this rule is the
// net UNDERNEATH it: a password that still reaches the server with a space
// in it (an old tab, a paste, a client that did not strip) is refused here
// rather than stored.
//
// A space in a password is the quiet cause of "my password is right but it
// says it is wrong": nobody can see it on the screen, and it gets typed
// differently every single time.
class NoSpaces implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/\s/u', $value)) {
            $fail('The :attribute must not contain any spaces.');
        }
    }
}
