<?php
namespace App;

use App\Traits\CreatedUpdatedInfo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Site extends Model
{
    use LogsActivity, CreatedUpdatedInfo;

    /**
     * The relations to eager load on every query.
     *
     * @var array
     */
    protected $with = [
        'state',
        'customer'
    ];
    
    protected $appends = ['path'];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'phone' => \App\Casts\PhoneNumber::class,
        'fax' => \App\Casts\PhoneNumber::class,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable =  [
        'name',
        'slug',
        'address1',
        'address2',
        'city',
        'state_id',
        'zip',
        'branch_office_id',
        'lat',
        'lon',
        'phone',
        'fax',
        'notes',
        'customer_id',
        'added_by',
        'updated_by',
        'updated_at'
    ];

    /**
     * The attributes to be logged using Spatie laravel-activitylog
     */

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['notes']);
    }

    /**
     * Get the Customer that this Site belongs to
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#one-to-many-inverse Laravel documentation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function customer()
    {
        return $this->belongsTo('App\Customer');
    }

    /**
     * Get the Systems associated with this Site
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#one-to-many Laravel documentation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function systems()
    {
        return $this->hasMany('App\System')->orderBy('name', 'asc');
    }

    /**
     * Work orders at this Site.
     */
    public function workOrders()
    {
        return $this->hasMany('App\WorkOrder');
    }

    /**
     * Get all the system types associated with this Site
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#has-many-through Laravel documentation
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasManyThrough
     */
    public function systemTypes()
    {
        return $this->hasManyThrough('App\SystemType', 'App\System');
    }

    /**
     * Get the State where this Site is located (address)
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#one-to-many-inverse Laravel documentation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function state()
    {
        return $this->belongsTo('App\State');
    }

    /**
     * Get the Branch Office that this Site belongs to
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#one-to-many-inverse Laravel documentation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function branchOffice()
    {
        return $this->belongsTo('App\BranchOffice');
    }

    /**
     * Get the url path associated with this Site
     *
     * @return string
     */
    public function path()
    {
        return '/sites/' . $this->id;
    }
    
    /**
     * Only sites with usable coordinates (lat/lon set and not 0,0).
     */
    public function scopeHasCoordinates($query)
    {
        return $query->whereNotNull('sites.lat')->whereNotNull('sites.lon')
            ->where('sites.lat', '<>', '')->where('sites.lon', '<>', '')
            ->where(function ($q) {
                $q->where('sites.lat', '<>', 0)->orWhere('sites.lon', '<>', 0);
            });
    }

    public function getPathAttribute()
    {
        return $this->path();
    }

    /**
     * Calculates distance or duration from the Site based on the provided origin coordinates (branch office location)
     *
     * Uses the Google Distance Matrix API. Results are cached for a day, so a
     * page view no longer makes two API calls per branch office. If Google
     * returns no route (missing coordinates, bad key, quota, no road route),
     * this returns a dash instead of crashing the page.
     *
     * @param  string $originLatitude  Latitude for the origination point
     * @param  string $originLongitude Longitude for the origination point
     * @param  string $type            Type of data desired (distance or duration)
     * @return string                  Distance in miles, duration text, or a dash when unavailable
     */
    public function travelCalculator($originLatitude, $originLongitude, $type)
    {
        $unavailable = '—';

        if (! $originLatitude || ! $originLongitude || ! $this->lat || ! $this->lon) {
            return $unavailable;
        }

        $cacheKey = 'travel:' . md5(implode(',', [$originLatitude, $originLongitude, $this->lat, $this->lon]));

        $element = Cache::get($cacheKey);

        if ($element === null) {
            $element = $this->fetchDistanceMatrixElement($originLatitude, $originLongitude);

            // Cache good answers for a day and failures for 10 minutes,
            // so a broken key or quota problem doesn't hammer the API.
            Cache::put($cacheKey, $element ?: false, $element ? 60 * 60 * 24 : 60 * 10); // seconds
        }

        if (! $element) {
            return $unavailable;
        }

        if ($type == 'distance' && isset($element['distance']['value'])) {
            return number_format($element['distance']['value'] / 1609.344, 1);
        }

        if ($type == 'duration' && isset($element['duration']['text'])) {
            return $element['duration']['text'];
        }

        return $unavailable;
    }

    /**
     * Ask Google for the route from the origin to this Site.
     *
     * @return array|null The Distance Matrix element, or null if there is no usable answer
     */
    protected function fetchDistanceMatrixElement($originLatitude, $originLongitude)
    {
        $query = http_build_query([
            'origins'      => $originLatitude . ',' . $originLongitude,
            'destinations' => $this->lat . ',' . $this->lon,
            'mode'         => 'driving',
            'language'     => 'en-EN',
            'units'        => 'imperial',
            'key'          => config('services.google_maps.key'),
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'https://maps.googleapis.com/maps/api/distancematrix/json?' . $query);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $body = curl_exec($ch);
        curl_close($ch);

        $json = $body ? json_decode($body, true) : null;

        if (! is_array($json) || \Illuminate\Support\Arr::get($json, 'status') !== 'OK') {
            Log::warning('Distance Matrix lookup failed for site ' . $this->id . ': '
                . (is_array($json) ? \Illuminate\Support\Arr::get($json, 'status', 'no status') . ' ' . \Illuminate\Support\Arr::get($json, 'error_message', '') : 'no response'));
            return null;
        }

        $element = \Illuminate\Support\Arr::get($json, 'rows.0.elements.0');

        if (! is_array($element) || \Illuminate\Support\Arr::get($element, 'status') !== 'OK') {
            return null;
        }

        return $element;
    }

    public function scopeFilter($query, $filters)
    {
        return $filters->apply($query);
    }

    /**
     * Contacts linked to this record (a contact can belong to many records).
     */
    public function contacts()
    {
        return $this->morphToMany('App\Contact', 'contactable')->withTimestamps()
            ->orderBy('contacts.last_name')->orderBy('contacts.first_name');
    }

    public function jobs()
    {
        return $this->hasMany('App\Job');
    }
}
