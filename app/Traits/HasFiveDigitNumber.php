<?php

namespace App\Traits;

use Illuminate\Database\UniqueConstraintViolationException;

/**
 * A five-digit number (00001, 00002...) in the `number` column, given the first time the
 * record is saved. Used by contractors, contacts and job categories.
 */
trait HasFiveDigitNumber
{
    public static function bootHasFiveDigitNumber()
    {
        static::creating(function ($model) {
            if (empty($model->number)) {
                $model->number = static::nextNumber();
            }
        });
    }

    /**
     * The next free number, e.g. 00012.
     */
    public static function nextNumber(): string
    {
        $last = (int) static::query()->withoutGlobalScopes()->max('number');

        return str_pad((string) ($last + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Create a record. Two people saving at the same moment could get the same number; the
     * unique index stops the second one, so it tries again with the next number.
     */
    public static function createNumbered(array $attributes)
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return static::create($attributes);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }
    }
}
