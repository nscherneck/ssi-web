<?php

namespace App\Casts;

use App\Support\PhoneNumber as Phone;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * Saves phone numbers as (555) 555-5555. Empty becomes null. A value that can't be read as a
 * phone number is saved as typed (forms validate first with App\Rules\PhoneNumber).
 */
class PhoneNumber implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        return $value;
    }

    public function set($model, string $key, $value, array $attributes)
    {
        if ($value === null) {
            return null;
        }
        $formatted = Phone::format($value);
        if ($formatted === '') {
            return null;
        }

        return $formatted ?? trim((string) $value);
    }
}
