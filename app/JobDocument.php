<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use Illuminate\Database\Eloquent\Model;

/**
 * A document on a job (a job has many), with an optional category from
 * Admin > Job Document Categories. The file lives on S3 at {path}/{file_name}.{ext};
 * opening it redirects to a 5 minute private link. added_by / updated_by are the users
 * who added it and last edited it.
 *
 * Table job_bid_documents: these started as "bid documents", and migrations here only
 * add things, so the table keeps that name.
 */
class JobDocument extends Model
{
    use CreatedUpdatedInfo;

    protected $table = 'job_bid_documents';

    protected $fillable = [
        'job_id', 'job_document_category_id', 'description', 'path', 'file_name', 'ext', 'added_by', 'updated_by',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function job()
    {
        return $this->belongsTo('App\Job');
    }

    public function category()
    {
        return $this->belongsTo('App\JobDocumentCategory', 'job_document_category_id');
    }

    public function getFullDocumentNameAttribute()
    {
        return $this->ext ? $this->file_name . '.' . $this->ext : $this->file_name;
    }

    public function path()
    {
        return '/jobs/documents/' . $this->id;
    }
}
