<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Customer extends Model
{
    use LogsActivity, CreatedUpdatedInfo;

    /**
     * The relations to eager load on every query.
     *
     * @var array
     */
    protected $with = ['state'];
    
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
    protected $fillable = [
        'name',
        'slug',
        'address1',
        'address2',
        'address3',
        'city',
        'state_id',
        'zip',
        'phone',
        'fax',
        'web',
        'email',
        'notes',
        'added_by',
        'updated_by',
        'updated_at',
    ];

    /**
     * The attributes to be logged using Spatie laravel-activitylog.
     *
     * @link https://github.com/spatie/laravel-activitylog GitHub repo for the Spatie package
     */

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['notes']);
    }

    /**
     * The "booting" method of Customer.
     *
     * @link https://laravel.com/docs/5.4/eloquent#global-scopes Laravel documentation link
     *
     * @return void
     */
    public static function boot()
    {
        parent::boot();

        static::addGlobalScope('siteCount', function ($builder) {
            $builder->withCount('sites');
        });

        static::addGlobalScope('systemsCount', function ($builder) {
            $builder->withCount('systems');
        });
    }

    /**
     * Get the Sites associated with this Customer.
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#one-to-many Laravel documentation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function sites()
    {
        return $this->hasMany('App\Site')->orderBy('name', 'asc');
    }

    /**
     * Work orders at any of this Customer's sites.
     */
    public function workOrders()
    {
        return $this->hasManyThrough('App\WorkOrder', 'App\Site');
    }

    /**
     * Get the State where this Customer is located (address).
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
     * Get the Systems associated with this Customer.
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#has-many-through Laravel documentation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasManyThrough
     */
    public function systems()
    {
        return $this->hasManyThrough('App\System', 'App\Site');
    }

    /**
     * Get the url path associated with this Customer.
     *
     * @return string
     */
    public function path()
    {
        return '/customers/' . $this->id;
    }
    
    public function getPathAttribute()
    {
        return $this->path();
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

    /**
     * Jobs at any of this Customer's sites.
     */
    public function jobs()
    {
        return $this->hasManyThrough('App\Job', 'App\Site');
    }
}
