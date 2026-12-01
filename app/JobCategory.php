<?php

namespace App;

use App\Traits\HasFiveDigitNumber;
use Illuminate\Database\Eloquent\Model;

/**
 * A job category (managed on Admin > Job Categories). A job can have several.
 */
class JobCategory extends Model
{
    use HasFiveDigitNumber;

    protected $fillable = ['name'];

    public function jobs()
    {
        return $this->belongsToMany('App\Job', 'site_job_categories', 'job_category_id', 'site_job_id');
    }
}
