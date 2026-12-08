<?php

namespace App\Http\Controllers\Photos;

use App\Photo;
use App\System;
use Illuminate\Http\Request;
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

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request, System $system)
    {
        $this->validate($request, [
            'image' => 'required|mimes:jpg,jpeg,png,bmp,webp|max:30720',
        ], [
            'image.max' => 'That photo is over 30 MB. Try a smaller one, or upload it from this site in a current browser, which shrinks photos first.',
            'image.mimes' => 'Photos must be JPG, PNG, BMP or WebP.',
        ]);

        // set the name of the file
        $this->setFileName($system);

        $photo = new Photo([
            'path'            => $this->destinationFullSizeImageFolder,
            'file_name'       => $this->imageName,
            'ext'             => $request->file('image')->getClientOriginalExtension(),
            'caption'         => (string) $request->caption,
            'photoable_type'  => 'App\System',
            'photoable_id'    => $system->id,
            'added_by'        => Auth::id()
        ]);

        // $file = $this->getUploadedFile();
        $this->saveImageFiles($photo);
        // Saved only after the image files are stored, so a failed upload leaves no broken photo.
        $photo->save();

        flash('Success!', 'Photo added.');

        return redirect($system->path() . '?tab=photos');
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
