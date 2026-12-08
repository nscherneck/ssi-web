<?php

namespace App\Http\Controllers\Photos;

use App\Photo;
use App\Component;
use Illuminate\Http\Request;
use App\Traits\ManagesImages;
use Illuminate\Support\Facades\Auth;

/**
 * Photos of components (parts). Works the same way as system photos: the
 * full size image and a 300x300 thumbnail go to S3 under
 * customer-data/component_photos, and a row goes in the photos table with
 * photoable_type App\Component.
 */
class ComponentPhotosController extends \App\Http\Controllers\Controller
{
    use ManagesImages;

    public function __construct()
    {
        $this->middleware('auth');
        $this->setImageDefaultsFromConfig('componentImage');
    }

    /**
     * Upload a new photo for a component.
     */
    public function store(Request $request, Component $component)
    {
        $this->validate($request, [
            'image' => 'required|mimes:jpg,jpeg,png,bmp,webp|max:30720',
        ], [
            'image.max' => 'That photo is over 30 MB. Try a smaller one, or upload it from this site in a current browser, which shrinks photos first.',
            'image.mimes' => 'Photos must be JPG, PNG, BMP or WebP.',
        ]);

        $this->setComponentFileName($component);

        $photo = new Photo([
            'path'            => $this->destinationFullSizeImageFolder,
            'file_name'       => $this->imageName,
            'ext'             => $request->file('image')->getClientOriginalExtension(),
            'caption'         => (string) $request->caption,
            'photoable_type'  => 'App\Component',
            'photoable_id'    => $component->id,
            'added_by'        => Auth::id()
        ]);

        $this->saveImageFiles($photo);
        // Saved only after the image files are stored, so a failed upload leaves no broken photo.
        $photo->save();

        flash('Success!', 'Photo added.');

        return redirect($component->path() . '?tab=photos');
    }

    /**
     * Show one component photo.
     */
    public function show(Photo $photo)
    {
        $component = $this->componentFor($photo);

        $photoNav = $photo->neighbours();

        return view('components.photos.show', compact('component', 'photo', 'photoNav'));
    }

    /**
     * Update the caption.
     */
    public function update(Request $request, Photo $photo)
    {
        $this->componentFor($photo);

        $photo->caption = $request->caption;
        $photo->save();

        flash('Success!', 'Photo updated.', 'success');

        return back();
    }

    /**
     * Delete the photo and its files.
     */
    public function destroy(Photo $photo)
    {
        $component = $this->componentFor($photo);

        $this->deleteExistingImages($photo);
        $photo->delete();

        flash('Success!', 'Photo deleted.', 'danger');

        return redirect($component->path() . '?tab=photos');
    }

    public function rotateLeft(Photo $photo)
    {
        return $this->rotatePhoto($photo, 90);
    }

    public function rotateRight(Photo $photo)
    {
        return $this->rotatePhoto($photo, -90);
    }

    protected function rotatePhoto(Photo $photo, $degrees)
    {
        $component = $this->componentFor($photo);
        $this->setComponentFileName($component); // new file name with current timestamp
        $this->rotate($photo, $degrees);

        $photo->file_name = $this->imageName;
        $photo->save();

        return back();
    }

    /**
     * The component a photo belongs to; 404 for system photos or a
     * component that no longer exists.
     */
    protected function componentFor(Photo $photo)
    {
        if (! $photo->isComponentPhoto()) {
            abort(404);
        }

        $component = Component::find($photo->photoable_id);

        if (! $component) {
            abort(404);
        }

        return $component;
    }
}
