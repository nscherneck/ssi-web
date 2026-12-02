<?php

namespace App;

use App\Traits\HasFiveDigitNumber;
use Illuminate\Database\Eloquent\Model;

/**
 * A Design, Fire Permit or Electrical Permit status for jobs (one table, told apart by
 * `kind`). Each kind has its own Admin page. Jobs point at a status by id, so renaming
 * one changes it everywhere.
 */
class JobTrackingStatus extends Model
{
    use HasFiveDigitNumber;

    /**
     * kind => [admin title, singular label, site_jobs column, admin URL slug]
     */
    const KINDS = [
        'design' => ['Design Statuses', 'Design Status', 'design_status_id', 'designstatuses'],
        'fire_permit' => ['Fire Permit Statuses', 'Fire Permit Status', 'fire_permit_status_id', 'firepermitstatuses'],
        'electrical_permit' => ['Electrical Permit Statuses', 'Electrical Permit Status', 'electrical_permit_status_id', 'electricalpermitstatuses'],
    ];

    protected $fillable = ['kind', 'name', 'color', 'sort_order'];

    /** @var array kind => Collection, cached per request */
    protected static $cache = [];

    public static function boot()
    {
        parent::boot();

        static::saved(function () { static::$cache = []; });
        static::deleted(function () { static::$cache = []; });
    }

    /**
     * Statuses of one kind, in order.
     */
    public static function ofKind($kind)
    {
        if (! isset(static::$cache[$kind])) {
            static::$cache[$kind] = static::where('kind', $kind)->orderBy('sort_order')->orderBy('id')->get();
        }

        return static::$cache[$kind];
    }

    public static function kindFromSlug($slug)
    {
        foreach (self::KINDS as $kind => $info) {
            if ($info[3] === $slug) {
                return $kind;
            }
        }

        return null;
    }

    public function column()
    {
        return self::KINDS[$this->kind][2];
    }

    public function badgeClass()
    {
        return isset(JobStatus::COLORS[$this->color]) ? 'badge-' . $this->color : 'badge-ghost';
    }

    /**
     * Jobs that have this status.
     */
    public function jobsQuery()
    {
        return Job::where($this->column(), $this->id);
    }
}
