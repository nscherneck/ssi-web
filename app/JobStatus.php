<?php

namespace App;

use App\Traits\HasFiveDigitNumber;
use Illuminate\Database\Eloquent\Model;

/**
 * A job status (managed on Admin > Job Statuses). Jobs store the status by NAME in
 * site_jobs.status, so renaming a status also renames it on its jobs (see rename()).
 *
 * The first status in the list is the one new jobs start in, and the one the Jobs page
 * shows by default.
 */
class JobStatus extends Model
{
    use HasFiveDigitNumber;

    /** Badge colors to pick from: key => label. The CSS classes are badge-{key}. */
    const COLORS = [
        'info' => 'Blue',
        'warning' => 'Amber',
        'success' => 'Green',
        'error' => 'Red',
        'primary' => 'Brand Red',
        'secondary' => 'Secondary',
        'neutral' => 'Gray',
    ];

    protected $fillable = ['name', 'color', 'sort_order'];

    /** @var \Illuminate\Support\Collection|null statuses in order, cached per request */
    protected static $cache;

    public static function boot()
    {
        parent::boot();

        static::saved(function () { static::$cache = null; });
        static::deleted(function () { static::$cache = null; });
    }

    /**
     * Every status, in order.
     */
    public static function ordered()
    {
        if (static::$cache === null) {
            static::$cache = static::orderBy('sort_order')->orderBy('id')->get();
        }

        return static::$cache;
    }

    public static function names(): array
    {
        return static::ordered()->pluck('name')->all();
    }

    /**
     * The status new jobs start in, and the Jobs page's default filter.
     */
    public static function defaultName()
    {
        $first = static::ordered()->first();

        return $first ? $first->name : null;
    }

    /**
     * daisyUI badge class for a status name.
     */
    public static function badgeFor($name)
    {
        $status = static::ordered()->firstWhere('name', $name);

        return $status && isset(self::COLORS[$status->color]) ? 'badge-' . $status->color : 'badge-ghost';
    }

    /**
     * Jobs with this status.
     */
    public function jobs()
    {
        return $this->hasMany('App\Job', 'status', 'name');
    }

    /**
     * Rename the status and every job that has it.
     */
    public function rename($name)
    {
        $old = $this->name;
        \Illuminate\Support\Facades\DB::transaction(function () use ($old, $name) {
            $this->update(['name' => $name]);
            if ($old !== $name) {
                // Plain update: not a status change, so no activity is logged on each job.
                \Illuminate\Support\Facades\DB::table('site_jobs')->where('status', $old)->update(['status' => $name]);
            }
        });
    }
}
