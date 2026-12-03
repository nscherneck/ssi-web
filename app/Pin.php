<?php
namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * A customer, site, system, manufacturer, component, job or work order that a user
 * has pinned to their activity page, or one of the list pages in PAGES.
 *
 * Page pins have pinnable_type 'page' and the page's number in pinnable_id, so they
 * need no extra columns; they have no pinnable model.
 */
class Pin extends Model
{
    /**
     * The most pins one user can have.
     */
    const MAX_PER_USER = 12;

    /**
     * Short names used in forms => model class stored in pinnable_type.
     */
    const TYPES = [
        'customer'     => 'App\Customer',
        'site'         => 'App\Site',
        'system'       => 'App\System',
        'manufacturer' => 'App\Manufacturer',
        'component'    => 'App\Component',
        'job'          => 'App\Job',
        'workorder'    => 'App\WorkOrder',
    ];

    /**
     * Words shown for each type, where ucfirst() of the short name isn't right.
     */
    const TYPE_LABELS = ['workorder' => 'Work Order'];

    /**
     * Icons (partials.icon) for each type, where the short name isn't an icon name.
     */
    const ICONS = ['workorder' => 'clipboard'];

    /**
     * List pages that can be pinned: key => [number stored in pinnable_id, title, URL, icon, permission].
     */
    const PAGE_TYPE = 'page';
    const PAGES = [
        'jobs'       => [1, 'Jobs', '/jobs', 'job', 'View Job'],
        'workorders' => [2, 'Work Orders', '/workorders', 'clipboard', 'View Work Order'],
    ];

    /**
     * The PAGES entry for a page number, or null.
     *
     * @param  int $number
     * @return array|null
     */
    public static function page($number)
    {
        foreach (self::PAGES as $page) {
            if ((int) $page[0] === (int) $number) {
                return $page;
            }
        }

        return null;
    }

    /**
     * Whether this pin is a list page rather than an item.
     *
     * @return bool
     */
    public function isPage()
    {
        return $this->pinnable_type === self::PAGE_TYPE;
    }

    /**
     * Where the pin links to.
     *
     * @return string
     */
    public function getUrlAttribute()
    {
        if ($this->isPage()) {
            $page = static::page($this->pinnable_id);
            return $page ? $page[2] : '/';
        }

        return $this->pinnable ? $this->pinnable->path() : '/';
    }

    protected $fillable = ['user_id', 'pinnable_type', 'pinnable_id', 'sort_order'];

    public function user()
    {
        return $this->belongsTo('App\User');
    }

    public function pinnable()
    {
        return $this->morphTo();
    }

    /**
     * The short type name (customer, site, system, manufacturer or component).
     *
     * @return string
     */
    public function getTypeAttribute()
    {
        if ($this->isPage()) {
            return self::PAGE_TYPE;
        }
        return array_search($this->pinnable_type, self::TYPES) ?: 'item';
    }

    /**
     * The type as words, e.g. "Work Order".
     *
     * @return string
     */
    public function getTypeLabelAttribute()
    {
        if ($this->isPage()) {
            return 'List';
        }
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    /**
     * The partials.icon name for the type.
     *
     * @return string
     */
    public function getIconAttribute()
    {
        if ($this->isPage()) {
            $page = static::page($this->pinnable_id);
            return $page ? $page[3] : 'pin';
        }
        return self::ICONS[$this->type] ?? $this->type;
    }

    /**
     * The text shown for the pinned item. Components have a model number
     * instead of a name.
     *
     * @return string
     */
    public function getLabelAttribute()
    {
        if ($this->isPage()) {
            $page = static::page($this->pinnable_id);
            return $page ? $page[1] : 'This page';
        }
        return static::labelFor($this->pinnable);
    }

    /**
     * The display name of a pinnable item.
     *
     * @param  \Illuminate\Database\Eloquent\Model|null $item
     * @return string
     */
    public static function labelFor($item)
    {
        if (! $item) {
            return 'This item';
        }
        if ($item instanceof Job) {
            return 'Job ' . $item->job_number;
        }
        if ($item instanceof WorkOrder) {
            return 'Work Order ' . $item->number;
        }

        return $item->name ?: ($item->model ?: 'This item');
    }

    /**
     * A user's pins in order, with their items loaded.
     *
     * Pins whose item no longer exists are deleted here,
     * so a removed item simply drops off the list.
     *
     * @param  \App\User $user
     * @return \Illuminate\Support\Collection
     */
    public static function forUser($user)
    {
        $pins = static::where('user_id', $user->id)
            ->whereIn('pinnable_type', array_merge(array_values(self::TYPES), [self::PAGE_TYPE]))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        // Page pins have no model to load.
        $pins->reject(function ($pin) {
            return $pin->isPage();
        })->load('pinnable');

        $orphans = $pins->filter(function ($pin) {
            return $pin->isPage() ? static::page($pin->pinnable_id) === null : $pin->pinnable === null;
        });
        $valid = $pins->diff($orphans);

        if ($orphans->count()) {
            static::whereIn('id', $orphans->pluck('id')->all())->delete();
        }

        return $valid->values();
    }

    /**
     * The pin a user has on a list page (a key of PAGES), if any.
     *
     * @param  \App\User $user
     * @param  string $key
     * @return \App\Pin|null
     */
    public static function findPageFor($user, $key)
    {
        return static::where('user_id', $user->id)
            ->where('pinnable_type', self::PAGE_TYPE)
            ->where('pinnable_id', self::PAGES[$key][0])
            ->first();
    }

    /**
     * The pin a user has on this item, if any.
     *
     * @param  \App\User $user
     * @param  \Illuminate\Database\Eloquent\Model $item
     * @return \App\Pin|null
     */
    public static function findFor($user, $item)
    {
        return static::where('user_id', $user->id)
            ->where('pinnable_type', get_class($item))
            ->where('pinnable_id', $item->id)
            ->first();
    }
}
