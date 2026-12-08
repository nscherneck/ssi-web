<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use App\Traits\HasFiveDigitNumber;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A person. A contact can belong to any number of contractors, customers, sites and
 * work orders (the `contactables` table). Its five-digit number is its URL: /contacts/00001.
 *
 * Activity: "created", "updated" (only when a logged field changes) and "deleted". The name is
 * logged too, so the feed can still name a contact after it has been deleted.
 */
class Contact extends Model
{
    use LogsActivity, CreatedUpdatedInfo, HasFiveDigitNumber;

    /**
     * What a contact can belong to: key used in URLs and forms => [model, label, relation].
     */
    const LINK_TYPES = [
        'contractor' => ['App\Contractor', 'Contractor', 'contractors'],
        'customer' => ['App\Customer', 'Customer', 'customers'],
        'site' => ['App\Site', 'Site', 'sites'],
        'workorder' => ['App\WorkOrder', 'Work Order', 'workOrders'],
    ];

    protected $fillable = [
        'first_name', 'last_name', 'title', 'address1', 'address2', 'city', 'state_id', 'zip',
        'mobile_phone', 'office_phone', 'fax', 'email1', 'email2', 'web', 'notes', 'added_by', 'updated_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'mobile_phone' => \App\Casts\PhoneNumber::class,
        'office_phone' => \App\Casts\PhoneNumber::class,
        'fax' => \App\Casts\PhoneNumber::class,
    ];

    /** Sortable columns of the Contacts table: key => SQL. */
    const SORTS = [
        'number' => 'contacts.number',
        'name' => "concat(coalesce(contacts.last_name, ''), ' ', contacts.first_name)",
        'location' => 'contacts.city',
        'email' => 'contacts.email1',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'number', 'first_name', 'last_name', 'title', 'address1', 'address2', 'city', 'state_id', 'zip',
                'mobile_phone', 'office_phone', 'fax', 'email1', 'email2', 'web', 'notes',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function getRouteKeyName()
    {
        return 'number';
    }

    public function state()
    {
        return $this->belongsTo('App\State');
    }

    public function contractors()
    {
        return $this->morphedByMany('App\Contractor', 'contactable')->withTimestamps()->orderBy('name');
    }

    public function customers()
    {
        return $this->morphedByMany('App\Customer', 'contactable')->withTimestamps()
            ->withoutGlobalScopes()->orderBy('name');
    }

    public function sites()
    {
        return $this->morphedByMany('App\Site', 'contactable')->withTimestamps()
            ->withoutGlobalScopes()->orderBy('name');
    }

    public function workOrders()
    {
        return $this->morphedByMany('App\WorkOrder', 'contactable')->withTimestamps()->orderBy('number', 'desc');
    }

    /**
     * The record a link points at, e.g. ('customer', 5) => the Customer, or null.
     */
    public static function linkTarget($type, $id)
    {
        if (! isset(self::LINK_TYPES[$type])) {
            return null;
        }
        $class = self::LINK_TYPES[$type][0];

        return $class::query()->withoutGlobalScopes()->find((int) $id);
    }

    /**
     * The LINK_TYPES key for a model, e.g. a Customer => 'customer'.
     */
    public static function linkType($model)
    {
        foreach (self::LINK_TYPES as $key => $info) {
            if ($model instanceof $info[0]) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Name to show for a linked record.
     */
    public static function linkLabel($model)
    {
        if ($model instanceof WorkOrder) {
            return 'Work Order ' . $model->number;
        }

        return $model->name;
    }

    public function getFullNameAttribute()
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * "Last, First" for sorted lists.
     */
    public function getSortNameAttribute()
    {
        return $this->last_name ? $this->last_name . ', ' . $this->first_name : $this->first_name;
    }

    public function path()
    {
        return '/contacts/' . $this->number;
    }

    public function getPathAttribute()
    {
        return $this->path();
    }

    public function location()
    {
        return trim(implode(', ', array_filter([$this->city, $this->state ? $this->state->abbreviated : null])));
    }

    /**
     * Search, and "belongs to" filter: link = contractor|customer|site|workorder|none.
     */
    public function scopeFilter($query, array $filters)
    {
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                foreach (['number', 'first_name', 'last_name', 'title', 'city', 'email1', 'email2', 'mobile_phone', 'office_phone'] as $col) {
                    $w->orWhere('contacts.' . $col, 'like', $like);
                }
                $w->orWhereRaw("concat(contacts.first_name, ' ', coalesce(contacts.last_name, '')) like ?", [$like]);
            });
        }
        $link = $filters['link'] ?? '';
        if (isset(self::LINK_TYPES[$link])) {
            $query->whereIn('contacts.id', function ($sub) use ($link) {
                $sub->select('contact_id')->from('contactables')->where('contactable_type', self::LINK_TYPES[$link][0]);
            });
        } elseif ($link === 'none') {
            $query->whereNotIn('contacts.id', function ($sub) {
                $sub->select('contact_id')->from('contactables');
            });
        }

        return $query;
    }
}
