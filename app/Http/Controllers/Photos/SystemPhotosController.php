<?php

namespace App\Http\Controllers\Photos;

use App\Photo;
use App\System;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Traits\ManagesImages;
use Illuminate\Support\Facades\Auth;

class SystemPhotosController extends \App\Http\Controllers\Controller
{
    use ManagesImages;

    public function __construct()
    {
        $this->middleware('auth');
        $this->setImageDefaultsFromConfig('systemImage');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /** Most photos one upload may carry (PHP's own default max_file_uploads is 20). */
    const MAX_PHOTOS_PER_UPLOAD = 20;

    /**
     * Add one or more photos to a System. The upload dialog sends image[] with several files;
     * a single image file is still accepted. Each photo gets its own caption (captions[]),
     * falling back to the shared caption.
     *
     * The site's own script (public/js/photo-upload.js) sends a multi-photo upload one photo per
     * request, asking for JSON, so it can show progress and say which photo failed. Without that
     * script the whole set arrives here at once: each photo is checked on its own, the good ones
     * are kept, and the ones that couldn't be added are named in the error message.
     */
    public function store(Request $request, System $system)
    {
        $this->validate($request, [
            'image' => 'required',
        ], [
            'image.required' => 'Choose at least one photo to upload.',
        ]);

        $files = array_values(array_filter(Arr::wrap($request->file('image'))));
        if (! $files) {
            throw ValidationException::withMessages(['image' => 'Choose at least one photo to upload.']);
        }
        if (count($files) > self::MAX_PHOTOS_PER_UPLOAD) {
            throw ValidationException::withMessages([
                'image' => 'Upload at most ' . self::MAX_PHOTOS_PER_UPLOAD . ' photos at a time.',
            ]);
        }

        $added = 0;
        $failed = [];
        foreach ($files as $index => $file) {
            try {
                $this->storeOnePhoto($system, $file, $this->captionFor($request, $index), $index);
                $added++;
            } catch (ValidationException $e) {
                if (count($files) === 1) {
                    throw $e;
                }
                $failed[] = $file->getClientOriginalName() . ': ' . implode(' ', Arr::flatten($e->errors()));
            }
        }

        if ($request->wantsJson()) {
            return response()->json(['added' => $added, 'redirect' => $system->path() . '?tab=photos']);
        }

        $redirect = redirect($system->path() . '?tab=photos');

        if ($added) {
            flash('Success!', $added === 1 ? 'Photo added.' : "{$added} photos added.");
        }
        if ($failed) {
            $redirect->withErrors(['image' => (count($failed) === 1 ? 'One photo' : count($failed) . ' photos')
                . ' could not be added. ' . implode(' ', $failed)]);
        }

        return $redirect;
    }

    /**
     * Each photo's own caption: captions[i] goes with the i-th file. A photo with no caption of
     * its own gets the shared "caption" (used when the page script isn't running).
     */
    private function captionFor(Request $request, $index)
    {
        $captions = $request->input('captions');
        if (is_array($captions) && isset($captions[$index]) && trim((string) $captions[$index]) !== '') {
            return trim((string) $captions[$index]);
        }

        return trim((string) $request->input('caption'));
    }

    /**
     * Check, resize and store one uploaded photo, then save its Photo row. Throws a
     * ValidationException (keyed 'image') when the file isn't a usable photo.
     */
    private function storeOnePhoto(System $system, UploadedFile $file, $caption, $index)
    {
        Validator::make(['image' => $file], [
            'image' => 'required|file|mimes:jpg,jpeg,png,bmp,webp|max:30720',
        ], [
            'image.max' => 'That photo is over 30 MB. Try a smaller one, or upload it from this site in a current browser, which shrinks photos first.',
            'image.mimes' => 'Photos must be JPG, PNG, BMP or WebP.',
            'image.file' => 'That photo did not finish uploading. Try again.',
        ])->validate();

        // File names carry a timestamp to the second; photos after the first in one upload get
        // a number on the end so they don't overwrite each other.
        $this->setFileName($system);
        if ($index > 0) {
            $this->imageName .= '_' . ($index + 1);
        }

        $photo = new Photo([
            'path'            => $this->destinationFullSizeImageFolder,
            'file_name'       => $this->imageName,
            'ext'             => $file->getClientOriginalExtension(),
            'caption'         => $caption,
            'photoable_type'  => 'App\System',
            'photoable_id'    => $system->id,
            'added_by'        => Auth::id()
        ]);

        $this->saveImageFileFrom($file, $photo);
        // Saved only after the image files are stored, so a failed upload leaves no broken photo.
        $photo->save();

        return $photo;
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Photo $photo)
    {
        if ($photo->isComponentPhoto()) {
            return redirect($photo->pathToComponentPhoto());
        }

        $photo = Photo::find($photo->id);
        $system = System::find($photo->photoable_id);

        $photoNav = $photo->neighbours();

        return view('systems.photos.show', compact('system', 'photo', 'photoNav'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Photo $photo)
    {
        if ($photo->isComponentPhoto()) {
            abort(404);
        }

        $photo->caption = $request->caption;
        $photo->save();

        flash('Success!', 'Photo updated.', 'success');

        return back();
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Photo $photo)
    {
        if ($photo->isComponentPhoto()) {
            abort(404);
        }

        $system = System::find($photo->photoable_id);

        $this->deleteExistingImages($photo);
        $photo->delete();

        flash('Success!', 'Photo deleted.', 'danger');

        return redirect($system->path() . '?tab=photos');
    }

    /**
     * Make this Photo the one shown at the top of its System's page.
     */
    public function makePrimary(Photo $photo)
    {
        if ($photo->isComponentPhoto()) {
            abort(404);
        }

        $system = System::findOrFail($photo->photoable_id);
        $system->primary_photo_id = $photo->id;
        $system->save();

        flash('Success!', 'Primary photo set.', 'success');

        return redirect($system->path());
    }

    public function rotateLeft(Photo $photo)
    {
        if ($photo->isComponentPhoto()) {
            abort(404);
        }

        $system = System::find($photo->photoable_id);
        $this->setFileName($system); // populates $this->imageName with current timestamp
        $this->rotate($photo, 90);

        $photo->file_name = $this->imageName;
        $photo->save();

        return back();
    }

    public function rotateRight(Photo $photo)
    {
        if ($photo->isComponentPhoto()) {
            abort(404);
        }

        $system = System::find($photo->photoable_id);
        $this->setFileName($system); // populates $this->imageName with current timestamp
        $this->rotate($photo, -90);

        $photo->file_name = $this->imageName;
        $photo->save();

        return back();
    }
}
