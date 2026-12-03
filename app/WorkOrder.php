<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A work order at one site. The customer is the site's customer (not stored).
 *
 * The number (yymmdd-xxxx) is the Pacific date it was created plus a per-day
 * sequence starting at 0001. It is set automatically when the work order is first
 * saved and is used in its URL: /workorders/261201-0001. Old links with the
 * four-digit year (/workorders/20261201-0001) still work.
 *
 * Activity: "created" when it is made, and "updated" only when the status changes
 * (no other field is logged).
 */
class WorkOrder extends Model
{
    use LogsActivity, CreatedUpdatedInfo;

    const CATEGORIES = ['Break Fix', 'Troubleshoot', 'Maintenance', 'ITM', 'Other'];
    const STATUSES = ['Open', 'On Hold', 'Closed'];
    const TIMEZONE = 'America/Los_Angeles';

    protected $table = 'site_work_orders';

    protected $fillable = [
        'site_id', 'system_id', 'category', 'status', 'scope', 'customer_order',
        'warranty', 'billed', 'paid', 'diagnosis', 'work_performed', 'added_by', 'updated_by',
    ];

    protected $casts = [
        'warranty' => 'boolean',
        'billed' => 'boolean',
        'paid' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'Open',
    ];

    public static function boot()
    {
        parent::boot();

        static::creating(function ($workOrder) {
            if (empty($workOrder->number)) {
                $workOrder->number = static::nextNumber();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /**
     * The next free number for today (Pacific time), e.g. 261201-0003.
     */
    public static function nextNumber(?Carbon $now = null): string
    {
        $prefix = ($now ?: Carbon::now(self::TIMEZONE))->setTimezone(self::TIMEZONE)->format('ymd') . '-';

        $last = static::where('number', 'like', $prefix . '%')->orderBy('number', 'desc')->value('number');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    public function getRouteKeyName()
    {
        return 'number';
    }

    /**
     * Find a work order from its URL. Numbers used to start with a four-digit year
     * (20261201-0001); those links are mapped to the short form (261201-0001).
     */
    public function resolveRouteBinding($value, $field = null)
    {
        if (($field === null || $field === 'number') && preg_match('/^\d{8}-\d{4}$/', (string) $value)) {
            $value = substr($value, 2);
        }

        return parent::resolveRouteBinding($value, $field);
    }

    public function site()
    {
        return $this->belongsTo('App\Site');
    }

    public function system()
    {
        return $this->belongsTo('App\System')->setEagerLoads([]);
    }

    /**
     * The customer, through the site.
     */
    public function getCustomerAttribute()
    {
        return $this->site ? $this->site->customer : null;
    }

    public function path()
    {
        return '/workorders/' . $this->number;
    }

    public function getPathAttribute()
    {
        return $this->path();
    }

    /**
     * The scope cut to one line for tables.
     */
    public function shortScope($limit = 80)
    {
        return Str::limit(preg_replace('/\s+/', ' ', (string) $this->scope), $limit);
    }

    /**
     * daisyUI badge class for a status.
     */
    public static function statusBadge($status)
    {
        $badges = ['Open' => 'badge-info', 'On Hold' => 'badge-warning', 'Closed' => 'badge-success'];

        return isset($badges[$status]) ? $badges[$status] : 'badge-ghost';
    }

    // ---- Filtering and sorting for the work order tables ----

    /**
     * Sortable columns: ?sort=key&dir=asc|desc. Values are whitelisted SQL.
     */
    const SORTS = [
        'number' => 'site_work_orders.number',
        'customer' => '(select customers.name from sites join customers on customers.id = sites.customer_id where sites.id = site_work_orders.site_id)',
        'site' => '(select sites.name from sites where sites.id = site_work_orders.site_id)',
        'system' => '(select systems.name from systems where systems.id = site_work_orders.system_id)',
        'category' => 'site_work_orders.category',
        'status' => "field(site_work_orders.status, 'Open', 'On Hold', 'Closed')",
    ];

    /**
     * Filters from the query string: q (number or text), status, category, site,
     * customer, and warranty / billed / paid as 'yes' or 'no'.
     */
    public function scopeFilter($query, array $filters)
    {
        $value = function ($key) use ($filters) {
            return isset($filters[$key]) && $filters[$key] !== '' ? $filters[$key] : null;
        };

        if ($q = $value('q')) {
            $query->where(function ($w) use ($q) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
                $w->where('site_work_orders.number', 'like', $like)
                    ->orWhere('site_work_orders.scope', 'like', $like)
                    ->orWhere('site_work_orders.customer_order', 'like', $like)
                    ->orWhere('site_work_orders.diagnosis', 'like', $like)
                    ->orWhere('site_work_orders.work_performed', 'like', $like);
            });
        }
        // Status and Category take one value or a list (status[]=Open&status[]=On Hold);
        // unknown values such as 'any' are ignored, so they mean no filter.
        $list = function ($key, array $allowed) use ($filters) {
            $picked = isset($filters[$key]) ? array_map('strval', array_filter((array) $filters[$key], 'is_scalar')) : [];
            return array_values(array_intersect($picked, $allowed));
        };
        if ($statuses = $list('status', self::STATUSES)) {
            $query->whereIn('site_work_orders.status', $statuses);
        }
        if ($categories = $list('category', self::CATEGORIES)) {
            $query->whereIn('site_work_orders.category', $categories);
        }
        if ($site = $value('site')) {
            $query->where('site_work_orders.site_id', (int) $site);
        }
        if ($customer = $value('customer')) {
            $query->whereIn('site_work_orders.site_id', function ($sub) use ($customer) {
                $sub->select('id')->from('sites')->where('customer_id', (int) $customer);
            });
        }
        foreach (['warranty', 'billed', 'paid'] as $flag) {
            if (in_array($value($flag), ['yes', 'no'], true)) {
                $query->where('site_work_orders.' . $flag, $value($flag) === 'yes');
            }
        }

        return $query;
    }

    /**
     * One page of work orders for a filterable, sortable table.
     * Returns [paginator, sort, dir]. Newest first by default.
     */
    public static function listing($query, array $input, $perPage = 25)
    {
        $sort = isset($input['sort']) && array_key_exists($input['sort'], self::SORTS) ? $input['sort'] : 'number';
        $dir = isset($input['dir']) && in_array($input['dir'], ['asc', 'desc'], true)
            ? $input['dir']
            : ($sort === 'number' ? 'desc' : 'asc');

        $workOrders = $query->filter($input)
            ->select('site_work_orders.*')
            ->with(['site.customer', 'site.state', 'system'])
            ->orderByRaw(self::SORTS[$sort] . ' ' . $dir)
            ->orderBy('site_work_orders.number', 'desc')
            ->paginate($perPage)
            ->appends(array_filter($input, function ($v) { return $v !== null && $v !== ''; }));

        return [$workOrders, $sort, $dir];
    }

    /**
     * Contacts linked to this record (a contact can belong to many records).
     */
    public function contacts()
    {
        return $this->morphToMany('App\Contact', 'contactable')->withTimestamps()
            ->orderBy('contacts.last_name')->orderBy('contacts.first_name');
    }
}
