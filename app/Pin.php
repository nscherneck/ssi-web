<?php
namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * A customer, site, system, manufacturer, component, job or work order that a user
 * has pinned to their activity page.
 */
class Pin extends Model
{
    /**
     * The most pins one user can have.
     */
    const MAX_PER_USER = 5;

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
        return array_search($this->pinnable_type, self::TYPES) ?: 'item';
    }

    /**
     * The type as words, e.g. "Work Order".
     *
     * @return string
     */
    public function getTypeLabelAttribute()
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    /**
     * The partials.icon name for the type.
     *
     * @return string
     */
    public function getIconAttribute()
    {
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
            ->whereIn('pinnable_type', array_values(self::TYPES))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->with('pinnable')
            ->get();

        $orphans = $pins->filter(function ($pin) {
            return $pin->pinnable === null;
        });
        $valid = $pins->reject(function ($pin) {
            return $pin->pinnable === null;
        });

        if ($orphans->count()) {
            static::whereIn('id', $orphans->pluck('id')->all())->delete();
        }

        return $valid->values();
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
