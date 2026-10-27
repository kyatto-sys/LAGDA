<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// A plate number runs at least SIX characters — "ABC12" is not a plate, it
// is half of one. The form already holds the line to seven on input (and
// strips every separator as it is typed); the server now means the minimum
// too, so anything shorter never reaches the verify screen.
//
// 'N/A' is the one value allowed through: an e-bike files no plate at all,
// the form writes that word for the student, and it carries no minimum.
class PlateNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '' || strtoupper(trim((string) $value)) === 'N/A') {
            return;
        }

        if (mb_strlen((string) $value) < 6) {
            $fail('The :attribute must be at least 6 characters.');
        }
    }
}
