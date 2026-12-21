<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use Illuminate\Database\Eloquent\Model;

/**
 * A bid document on a job (a job has many). The file lives on S3 at
 * {path}/{file_name}.{ext}; opening it redirects to a 5 minute private link.
 * added_by / updated_by are the users who added it and last edited its description.
 */
class BidDocument extends Model
{
    use CreatedUpdatedInfo;

    protected $table = 'job_bid_documents';

    protected $fillable = [
        'job_id', 'description', 'path', 'file_name', 'ext', 'added_by', 'updated_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function job()
    {
        return $this->belongsTo('App\Job');
    }

    public function getFullDocumentNameAttribute()
    {
        return $this->ext ? $this->file_name . '.' . $this->ext : $this->file_name;
    }

    public function path()
    {
        return '/jobs/biddocuments/' . $this->id;
    }
}
