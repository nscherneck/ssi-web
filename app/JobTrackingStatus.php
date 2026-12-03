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

    /** Container key prefix: each kind's list is cached once per app instance (request / test). */
    const CACHE_KEY = 'job-tracking-statuses.';

    public static function boot()
    {
        parent::boot();

        $forget = function ($status) { app()->forgetInstance(self::CACHE_KEY . $status->kind); };
        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * Statuses of one kind, in order.
     */
    public static function ofKind($kind)
    {
        if (! app()->bound(self::CACHE_KEY . $kind)) {
            app()->instance(self::CACHE_KEY . $kind, static::where('kind', $kind)->orderBy('sort_order')->orderBy('id')->get());
        }

        return app(self::CACHE_KEY . $kind);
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
