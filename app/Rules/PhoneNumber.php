<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// A contact number is ELEVEN digits — always.
//
// The rule this replaces was 'string|max:11', which only ever said "no more
// than eleven": a five-digit number passed and was stored as the student's
// phone, and the admin's verify screen showed it as if it were one. The
// form has always asked for eleven (maxlength, pattern); the server now
// means it too.
//
// 'N/A' is the one value allowed through: an e-bike registration files no
// guardian contact, the record carries that word for good, and a renewal
// carries it straight back into this form.
class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || $value === 'N/A') {
            return;
        }

        if (! preg_match('/^\d{11}$/', (string) $value)) {
            $fail('The :attribute must be exactly 11 digits (e.g. 09171234567).');
        }
    }
}
