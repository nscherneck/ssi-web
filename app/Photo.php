<?php

namespace App;

use App\Traits\CreatedUpdatedInfo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Photo extends Model
{
    use LogsActivity, CreatedUpdatedInfo;

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $casts = [
        'updated_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'caption',
        'photoable_id',
        'photoable_type',
        'path',
        'file_name',
        'ext',
        'added_by',
        'updated_by'
    ];

    /**
     * The attributes to be logged using Spatie laravel-activitylog
     *
     * @var array
     */

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['caption']);
    }

    /**
     * Get all of the owning photoable models.
     *
     * @link https://laravel.com/docs/5.4/eloquent-relationships#polymorphic-relations Laravel documentation link
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function photoable()
    {
        return $this->morphTo();
    }

    /**
     * Get the url path associated with this Photo
     *
     * @return string
     */
    public function pathToSystemPhoto()
    {
        return '/systems/photos' . '/' . $this->id;
    }

    /**
     * Get the url path of a component Photo's page
     *
     * @return string
     */
    public function pathToComponentPhoto()
    {
        return '/components/photos' . '/' . $this->id;
    }

    /**
     * Whether this Photo belongs to a Component (otherwise it is a System photo).
     *
     * @return bool
     */
    public function isComponentPhoto()
    {
        return $this->photoable_type === 'App\Component';
    }

    /**
     * Whether this Photo belongs to a Work Order.
     *
     * @return bool
     */
    public function isWorkOrderPhoto()
    {
        return $this->photoable_type === 'App\WorkOrder';
    }

    /**
     * Get the url path of this Photo's page, for system or component photos.
     * Work order photos have no page of their own: this is the work order's photos.
     *
     * @return string
     */
    public function pagePath()
    {
        if ($this->isWorkOrderPhoto()) {
            return $this->photoable ? $this->photoable->path() . '#photos' : '/workorders';
        }

        return $this->isComponentPhoto() ? $this->pathToComponentPhoto() : $this->pathToSystemPhoto();
    }

    /**
     * The full size image url (S3) for this Photo.
     *
     * @return string
     */
    public function url()
    {
        return config($this->photoConfigKey() . '.url') . $this->file_name . '.' . $this->ext;
    }

    /**
     * The thumbnail image url (S3) for this Photo.
     *
     * @return string
     */
    public function thumbnailUrl()
    {
        return config($this->photoConfigKey() . '.thumbnail-url') . $this->file_name . '.' . $this->ext;
    }

    /**
     * Key in config/constants.php that holds this Photo's base urls.
     *
     * @return string
     */
    protected function photoConfigKey()
    {
        if ($this->isWorkOrderPhoto()) {
            return 'constants.WORK_ORDER_PHOTO';
        }

        return $this->isComponentPhoto() ? 'constants.COMPONENT_PHOTO' : 'constants.PHOTO';
    }

    /**
     * Get the file size of the Photo, e.g. "1.25 Mb". "File missing" when the image isn't in
     * storage (an upload that failed part way), so the photo's page still opens and it can be
     * deleted.
     *
     * @return string
     */
    public function getFilesize()
    {
        try {
            return round(Storage::size($this->path . "/" . $this->file_name . "." . $this->ext) / 1000000, 2) . " Mb";
        } catch (\Throwable $e) {
            return 'File missing';
        }
    }
}
