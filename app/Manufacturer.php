<?php
namespace App;

use App\Traits\CreatedUpdatedInfo;
use Illuminate\Database\Eloquent\Model;

class Manufacturer extends Model
{
    use CreatedUpdatedInfo;

    /** Phone numbers are saved as (555) 555-5555. */
    protected $casts = [
        'phone' => \App\Casts\PhoneNumber::class,
        'fax' => \App\Casts\PhoneNumber::class,
    ];

    /**
     * Get the Components associated with this Manufacturer
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#one-to-many Laravel documentation.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function components()
    {
        return $this->hasMany('App\Component')->orderBy('model', 'asc');
    }

    /**
     * Get the state where this Manufacturer is located (address)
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
     * Get the url path associated with this Manufacturer
     *
     * @return string
     */
    public function path()
    {
        return '/manufacturer/' . $this->id;
    }
    
    public function getAbbreviatedWebAttribute()
    {
        if (strlen($this->web) > 50) {
            return \Illuminate\Support\Str::limit($this->web, 50);
        }

        return $this->web;
    }
    
    public function getPluralizedComponentAttribute()
    {
        return \Illuminate\Support\Str::plural('Component', $this->components()->count());
    }
}
