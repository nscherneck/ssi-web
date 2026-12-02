<?php

namespace App\Rules;

use App\Support\PhoneNumber as Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A 10-digit US phone number (any punctuation, optional extension).
 *
 * Pass the record's current value to let an older, unformatted number through unchanged,
 * so editing something else on a record never forces fixing a phone number saved years ago.
 */
class PhoneNumber implements ValidationRule
{
    public function __construct(protected $current = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }
        if ($this->current !== null && trim((string) $value) === trim((string) $this->current)) {
            return;
        }
        if (!Phone::isValid($value)) {
            $fail('The :attribute must be a 10-digit phone number, like ' . Phone::EXAMPLE . '.');
        }
    }
}
