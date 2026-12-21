<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A job at one site, done by a contractor. The job number is typed in and must be unique.
 * The customer is the site's customer (not stored). Table: site_jobs (Laravel's queue
 * uses the name `jobs`).
 *
 * Activity: "created" when it is made, and "updated" only when the status changes.
 * Statuses come from the job_statuses table (Admin > Job Statuses); the name is stored here.
 */
class Job extends Model
{
    use LogsActivity, CreatedUpdatedInfo;

    protected $table = 'site_jobs';

    protected $fillable = [
        'job_number', 'site_id', 'system_id', 'contractor_id', 'status', 'scope', 'added_by', 'updated_by',
        'design_work', 'design_status_id', 'fire_permit_status_id', 'electrical_permit_status_id',
    ];

    protected $casts = [
        'design_work' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function site()
    {
        return $this->belongsTo('App\Site');
    }

    public function system()
    {
        return $this->belongsTo('App\System')->setEagerLoads([]);
    }

    public function contractor()
    {
        return $this->belongsTo('App\Contractor');
    }

    public function designStatus()
    {
        return $this->belongsTo('App\JobTrackingStatus', 'design_status_id');
    }

    public function firePermitStatus()
    {
        return $this->belongsTo('App\JobTrackingStatus', 'fire_permit_status_id');
    }

    public function electricalPermitStatus()
    {
        return $this->belongsTo('App\JobTrackingStatus', 'electrical_permit_status_id');
    }

    public function categories()
    {
        return $this->belongsToMany('App\JobCategory', 'site_job_categories', 'site_job_id', 'job_category_id')
            ->orderBy('job_categories.name');
    }

    /** Bid documents, newest first. */
    public function bidDocuments()
    {
        return $this->hasMany('App\BidDocument')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function getCustomerAttribute()
    {
        return $this->site ? $this->site->customer : null;
    }

    public function path()
    {
        return '/jobs/' . $this->id;
    }

    public function getPathAttribute()
    {
        return $this->path();
    }

    public function shortScope($limit = 80)
    {
        return Str::limit(\App\Support\Markdown::toPlain($this->scope), $limit);
    }

    public static function statusBadge($status)
    {
        return JobStatus::badgeFor($status);
    }

    // ---- Filtering and sorting for the jobs tables ----

    const SORTS = [
        'job_number' => 'site_jobs.job_number',
        'customer' => '(select customers.name from sites join customers on customers.id = sites.customer_id where sites.id = site_jobs.site_id)',
        'site' => '(select sites.name from sites where sites.id = site_jobs.site_id)',
        'contractor' => '(select contractors.name from contractors where contractors.id = site_jobs.contractor_id)',
        'status' => '(select job_statuses.sort_order from job_statuses where job_statuses.name = site_jobs.status)',
        'created' => 'site_jobs.created_at',
    ];

    /**
     * Filters: q (job number or scope), contractor (id), customer (id), site (id), design_work (yes/no),
     * and these, which take one value or several (status[]=...): status (names), category (ids),
     * design / fire_permit / electrical_permit (status ids).
     */
    public function scopeFilter($query, array $filters)
    {
        $value = function ($key) use ($filters) {
            return isset($filters[$key]) && is_string($filters[$key]) && $filters[$key] !== '' ? $filters[$key] : null;
        };
        // Filters that can have several values: status[]=Open&status[]=Closed (a single
        // status=Open still works). Empty when nothing is picked, which means "any".
        $list = function ($key) use ($filters) {
            $raw = $filters[$key] ?? [];
            return array_values(array_filter(array_map('strval', is_array($raw) ? $raw : [$raw]), function ($v) {
                return $v !== '';
            }));
        };
        $ids = function ($key) use ($list) {
            return array_values(array_filter(array_map('intval', $list($key))));
        };

        if ($q = $value('q')) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('site_jobs.job_number', 'like', $like)->orWhere('site_jobs.scope', 'like', $like);
            });
        }
        // Unknown names (e.g. the old status=any) are ignored.
        if ($statuses = array_values(array_intersect($list('status'), JobStatus::names()))) {
            $query->whereIn('site_jobs.status', $statuses);
        }
        // A job matches if it has ANY of the picked categories.
        if ($categories = $ids('category')) {
            $query->whereIn('site_jobs.id', function ($sub) use ($categories) {
                $sub->select('site_job_id')->from('site_job_categories')->whereIn('job_category_id', $categories);
            });
        }
        foreach (['design' => 'design_status_id', 'fire_permit' => 'fire_permit_status_id', 'electrical_permit' => 'electrical_permit_status_id'] as $key => $column) {
            if ($picked = $ids($key)) {
                $query->whereIn('site_jobs.' . $column, $picked);
            }
        }
        if (in_array($value('design_work'), ['yes', 'no'], true)) {
            $query->where('site_jobs.design_work', $value('design_work') === 'yes');
        }
        if ($contractor = $value('contractor')) {
            $query->where('site_jobs.contractor_id', (int) $contractor);
        }
        if ($site = $value('site')) {
            $query->where('site_jobs.site_id', (int) $site);
        }
        if ($customer = $value('customer')) {
            $query->whereIn('site_jobs.site_id', function ($sub) use ($customer) {
                $sub->select('id')->from('sites')->where('customer_id', (int) $customer);
            });
        }

        return $query;
    }

    /**
     * One page of jobs for a filterable, sortable table. Returns [paginator, sort, dir].
     * Newest first by default.
     */
    public static function listing($query, array $input, $perPage = 25)
    {
        $sort = isset($input['sort']) && array_key_exists($input['sort'], self::SORTS) ? $input['sort'] : 'created';
        $dir = isset($input['dir']) && in_array($input['dir'], ['asc', 'desc'], true)
            ? $input['dir']
            : ($sort === 'created' ? 'desc' : 'asc');

        $jobs = $query->filter($input)
            ->select('site_jobs.*')
            ->with(['site.customer', 'system', 'contractor', 'categories', 'designStatus', 'firePermitStatus', 'electricalPermitStatus'])
            ->orderByRaw(self::SORTS[$sort] . ' ' . $dir)
            ->orderBy('site_jobs.id', 'desc')
            ->paginate($perPage)
            ->appends(array_filter($input, function ($v) { return $v !== null && $v !== ''; }));

        return [$jobs, $sort, $dir];
    }
}
