<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * A category for job documents (Bid, Permit, Submittal...), managed on
 * Admin > Job Document Categories. A document has one or none.
 */
class JobDocumentCategory extends Model
{
    protected $fillable = ['name'];

    public function documents()
    {
        return $this->hasMany('App\JobDocument', 'job_document_category_id');
    }
}
