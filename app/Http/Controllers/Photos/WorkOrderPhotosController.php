<?php

namespace App\Http\Controllers\Photos;

use App\Photo;
use App\WorkOrder;
use App\Traits\ManagesImages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Photos on a work order. Stored like system and component photos: the full size
 * image and a 300x300 thumbnail go to S3 under customer-data/work_order_photos,
 * and a row goes in the photos table with photoable_type App\WorkOrder.
 */
class WorkOrderPhotosController extends \App\Http\Controllers\Controller
{
    use ManagesImages;

    public function __construct()
    {
        $this->setImageDefaultsFromConfig('workOrderImage');
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        $request->validate([
            'image' => 'required|mimes:jpg,jpeg,png,bmp,webp|max:30720',
            'caption' => 'nullable|string|max:255',
        ], [
            'image.max' => 'That photo is over 30 MB. Try a smaller one, or upload it from this site in a current browser, which shrinks photos first.',
            'image.mimes' => 'Photos must be JPG, PNG, BMP or WebP.',
        ]);

        $this->setWorkOrderFileName($workOrder);

        $photo = new Photo([
            'path'           => $this->destinationFullSizeImageFolder,
            'file_name'      => $this->imageName,
            'ext'            => strtolower($request->file('image')->getClientOriginalExtension()),
            'caption'        => (string) $request->caption,
            'photoable_type' => 'App\WorkOrder',
            'photoable_id'   => $workOrder->id,
            'added_by'       => Auth::id(),
        ]);

        $this->saveImageFiles($photo);
        // Saved only after the image files are stored, so a failed upload leaves no broken photo.
        $photo->save();

        flash('Success!', 'Photo added.');

        return redirect($workOrder->path() . '?tab=photos');
    }

    public function update(Request $request, Photo $photo)
    {
        $workOrder = $this->workOrderFor($photo);
        $request->validate(['caption' => 'nullable|string|max:255']);

        $photo->caption = (string) $request->caption;
        $photo->updated_by = Auth::id();
        $photo->save();

        flash('Success!', 'Caption updated.');

        return redirect($workOrder->path() . '?tab=photos');
    }

    public function destroy(Photo $photo)
    {
        $workOrder = $this->workOrderFor($photo);

        $this->deleteExistingImages($photo);
        $photo->delete();

        flash('Success!', 'Photo deleted.', 'danger');

        return redirect($workOrder->path() . '?tab=photos');
    }

    /**
     * The work order a photo belongs to; 404 for any other photo.
     */
    protected function workOrderFor(Photo $photo)
    {
        if (! $photo->isWorkOrderPhoto() || ! ($workOrder = WorkOrder::find($photo->photoable_id))) {
            abort(404);
        }

        return $workOrder;
    }
}
