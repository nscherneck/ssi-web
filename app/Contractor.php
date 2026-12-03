<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use App\Traits\HasFiveDigitNumber;
use Illuminate\Database\Eloquent\Model;

/**
 * A contractor (outside company) that does jobs. Its five-digit number is its URL:
 * /contractors/00001.
 */
class Contractor extends Model
{
    use CreatedUpdatedInfo, HasFiveDigitNumber;

    protected $fillable = [
        'name', 'address1', 'address2', 'city', 'state_id', 'zip', 'phone', 'email', 'web', 'notes',
        'added_by', 'updated_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'phone' => \App\Casts\PhoneNumber::class,
    ];

    /** Sortable columns of the Contractors table: key => SQL. */
    const SORTS = [
        'number' => 'contractors.number',
        'name' => 'contractors.name',
        'location' => 'contractors.city',
        'contacts' => 'contacts_count',
        'jobs' => 'jobs_count',
    ];

    public function getRouteKeyName()
    {
        return 'number';
    }

    public function state()
    {
        return $this->belongsTo('App\State');
    }

    public function contacts()
    {
        return $this->morphToMany('App\Contact', 'contactable')->withTimestamps()
            ->orderBy('contacts.last_name')->orderBy('contacts.first_name');
    }

    public function jobs()
    {
        return $this->hasMany('App\Job');
    }

    public function path()
    {
        return '/contractors/' . $this->number;
    }

    public function getPathAttribute()
    {
        return $this->path();
    }

    /**
     * "Portland, OR", or whatever part of it is filled in.
     */
    public function location()
    {
        return trim(implode(', ', array_filter([$this->city, $this->state ? $this->state->abbreviated : null])));
    }

    /**
     * One-line street address for map apps, e.g. "1 Main St, Bend, OR 97701" ('' if none is set).
     */
    public function directionsAddress()
    {
        if (! trim((string) $this->address1) && ! trim((string) $this->city) && ! trim((string) $this->zip)) {
            return '';
        }

        return trim(implode(', ', array_filter([trim((string) $this->address1), $this->location()])) . ' ' . trim((string) $this->zip));
    }
}
