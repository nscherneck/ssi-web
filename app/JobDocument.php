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

    /** Extension => [icon, color class, label], for the file-type icons on the Documents tab. */
    const FILE_TYPES = [
        'pdf' => ['file-pdf', 'text-red-600', 'PDF'],
        'doc' => ['file-word', 'text-blue-600', 'Word'], 'docx' => ['file-word', 'text-blue-600', 'Word'],
        'rtf' => ['file-word', 'text-blue-600', 'Word'], 'odt' => ['file-word', 'text-blue-600', 'Word'],
        'xls' => ['file-excel', 'text-green-600', 'Excel'], 'xlsx' => ['file-excel', 'text-green-600', 'Excel'],
        'xlsm' => ['file-excel', 'text-green-600', 'Excel'], 'csv' => ['file-excel', 'text-green-600', 'CSV'],
        'ods' => ['file-excel', 'text-green-600', 'Excel'],
        'ppt' => ['file-ppt', 'text-orange-600', 'PowerPoint'], 'pptx' => ['file-ppt', 'text-orange-600', 'PowerPoint'],
        'jpg' => ['file-image', 'text-purple-600', 'Image'], 'jpeg' => ['file-image', 'text-purple-600', 'Image'],
        'png' => ['file-image', 'text-purple-600', 'Image'], 'gif' => ['file-image', 'text-purple-600', 'Image'],
        'heic' => ['file-image', 'text-purple-600', 'Image'], 'webp' => ['file-image', 'text-purple-600', 'Image'],
        'tif' => ['file-image', 'text-purple-600', 'Image'], 'tiff' => ['file-image', 'text-purple-600', 'Image'],
        'bmp' => ['file-image', 'text-purple-600', 'Image'],
        'zip' => ['file-zip', 'text-amber-600', 'Zip'], '7z' => ['file-zip', 'text-amber-600', 'Zip'],
        'rar' => ['file-zip', 'text-amber-600', 'Zip'],
        'txt' => ['file-text', 'text-base-content/60', 'Text'],
        'dwg' => ['file-other', 'text-cyan-600', 'DWG'], 'dxf' => ['file-other', 'text-cyan-600', 'DXF'],
    ];

    /** ['icon' => ..., 'color' => ..., 'label' => ...] for this file's type. Unknown types get a plain grey file. */
    public function fileType()
    {
        $ext = strtolower((string) $this->ext);
        [$icon, $color, $label] = self::FILE_TYPES[$ext] ?? ['file-other', 'text-base-content/50', $ext !== '' ? strtoupper($ext) : 'File'];

        return ['icon' => $icon, 'color' => $color, 'label' => $label];
    }

    public function path()
    {
        return '/jobs/documents/' . $this->id;
    }
}
