<?php

namespace App\Support;

/**
 * US phone numbers stored as "(555) 555-5555", with an optional extension: "(555) 555-5555 x123".
 *
 * Any punctuation is accepted on input ("555.555.5555", "+1 555 555 5555", "5555555555 ext. 12").
 * A leading country code 1 is dropped. Anything that isn't 10 digits is not a phone number.
 */
class PhoneNumber
{
    /** Shown when a value can't be read as a phone number. */
    const EXAMPLE = '(555) 555-5555';

    /**
     * The value in (555) 555-5555 form, '' for an empty value, or null when it isn't a phone number.
     */
    public static function format($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        // Split off an extension: "x123", "ext 123", "ext. 123", "extension 123", "#123".
        $extension = '';
        if (preg_match('/^(.*?)\s*(?:ext(?:ension)?\.?|x|#)\s*(\d{1,6})$/i', $value, $m)) {
            $value = $m[1];
            $extension = $m[2];
        }

        // Only digits and the usual punctuation may remain.
        if (!preg_match('/^[\d\s().+\-\/]+$/', $value)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);
        if (strlen($digits) === 11 && $digits[0] === '1') {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) !== 10) {
            return null;
        }

        $formatted = sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6));

        return $extension === '' ? $formatted : $formatted . ' x' . $extension;
    }

    public static function isValid($value): bool
    {
        return self::format($value) !== null;
    }
}
