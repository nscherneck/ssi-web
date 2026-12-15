<?php

namespace App\Traits;

use Illuminate\Support\Facades\Config;
use Intervention\Image\Laravel\Facades\Image;
use Intervention\Image\Interfaces\ImageInterface as InterventionImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

trait ManagesImages
{
    public $destinationFullSizeImageFolder;
    public $destinationThumbnailImageFolder;
    public $fullSizeImagePath;
    public $thumbnailImagePath;
    public $thumbnailImagePrefix;
    public $thumbnailImageHeight;
    public $thumbnailImageWidth;
    public $extension;
    public $file;
    public $imageDefaults;
    public $imageName;

    private function setImageDefaultsFromConfig($imageTypeKey)
    {
        $imageType = 'image-defaults.' . $imageTypeKey;

        $this->imageDefaults = Config::get($imageType);

        $this->setImageProperties();
    }

    private function setImageProperties()
    {
        foreach ($this->imageDefaults as $propertyName => $propertyValue) {
            if (property_exists($this, $propertyName)) {
                $this->$propertyName = $propertyValue;
            }
        }
    }

    private function setFileName($system)
    {
        $this->imageName = $this->processString($system->site->customer->name);
        $this->imageName .= $this->processString($system->site->name);
        $this->imageName .= $this->processString($system->name);
        $this->imageName .= date('Ymd_Gis');
    }

    /**
     * File name for a component photo: manufacturer_model_timestamp.
     */
    private function setComponentFileName($component)
    {
        $this->imageName = $this->processString($component->manufacturer ? $component->manufacturer->name : '');
        $this->imageName .= $this->processString($component->model);
        $this->imageName .= date('Ymd_Gis');
    }

    /**
     * File name for a work order photo: number_timestamp.
     */
    private function setWorkOrderFileName($workOrder)
    {
        $this->imageName = 'wo_' . $this->processString($workOrder->number);
        $this->imageName .= date('Ymd_Gis');
    }

    private function processString($string)
    {
        // 1. strip special characters
        // 2. remove spaces
        // 3. convert to lower case
        return strtolower(str_replace(' ', '_', preg_replace('/[^a-zA-Z0-9 ]/', '', $string))) . '_';
    }

    private function setFileAttributes($model)
    {
        // $this->imageName = $model->file_name;
        $this->extension = $model->ext;
    }

    private function setImageFile(UploadedFile $file)
    {
        $this->file = $file;
    }

    // NEW IMAGES

    private function getUploadedFile()
    {
        return $file = request()->file('image');
    }

    /**
     * Longest side, in pixels, of a stored full-size photo. Phone photos are often 6000-8000px;
     * this is plenty to zoom in on a nameplate and keeps uploads, storage and memory small.
     */
    private $maxPhotoEdge = 3000;

    /**
     * Largest photo, in pixels, the server will decode. GD holds about 4 bytes per pixel and
     * briefly two copies (turning it upright makes a second one), so 40 MP is ~320 MB. Photos
     * from the site are shrunk in the browser first (public/js/photo-upload.js), so only an
     * upload made without that ever gets near this.
     */
    private $maxPhotoPixels = 40000000;

    /**
     * Photo work holds whole decoded images in memory. Give these requests 512 MB (the default
     * is 256 MB), which fits a photo up to $maxPhotoPixels while staying well inside the
     * server's own memory, so the worker is never killed mid-request.
     */
    private function allowMemoryForImages()
    {
        $current = ini_get('memory_limit');
        if ($current === '-1') {
            return;
        }
        $bytes = function ($value) {
            $value = trim((string) $value);
            $unit = strtolower(substr($value, -1));
            $number = (int) $value;
            return $number * (['g' => 1073741824, 'm' => 1048576, 'k' => 1024][$unit] ?? 1);
        };
        if ($bytes($current) < 536870912) {
            @ini_set('memory_limit', '512M');
        }
    }

    /**
     * Refuse, with a clear message, a file that isn't an image or is too many pixels to process.
     * Reads only the file's header, so it costs nothing.
     */
    private function checkPhotoSize($filePath)
    {
        $size = @getimagesize($filePath);
        if (! $size || empty($size[0]) || empty($size[1])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => 'That file could not be read as a photo. Try a JPG or PNG.',
            ]);
        }
        if ($size[0] * $size[1] > $this->maxPhotoPixels) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => "That photo is too large to process ({$size[0]} x {$size[1]} pixels). "
                    . 'Upload it from this site in a current browser (it shrinks photos first), or resize it to under 6000 pixels wide.',
            ]);
        }
    }

    private function makeImageAndThumbnail()
    {
        $filePath = $this->file->getRealPath();
        $this->checkPhotoSize($filePath);
        $this->allowMemoryForImages();

        // Decode once (rotated upright from its EXIF data), shrink it right away so only one
        // full-resolution copy is ever in memory, then make the thumbnail from the smaller copy.
        $image = Image::decodePath($filePath);
        $image->scaleDown($this->maxPhotoEdge, $this->maxPhotoEdge);
        $thumbnail = (clone $image)->resize($this->thumbnailImageWidth, $this->thumbnailImageHeight);

        $fullSizeImagePath = "{$this->destinationFullSizeImageFolder}/{$this->imageName}.{$this->extension}";
        $thumbnailImagePath = "{$this->destinationThumbnailImageFolder}/{$this->thumbnailImagePrefix}{$this->imageName}.{$this->extension}";

        $this->uploadFullSizeImage($image, $fullSizeImagePath);
        unset($image);
        $this->uploadThumbnailImage($thumbnail, $thumbnailImagePath);
    }

    private function uploadFullSizeImage(InterventionImage $image, $path)
    {
        $this->uploadToStorage($image, $path);
    }

    private function uploadThumbnailImage(InterventionImage $image, $path)
    {
        $this->uploadToStorage($image, $path);
    }

    private function newFileIsUploaded()
    {
        if (empty(request()->file('image'))) {
            throw new \Exception('Image upload was unsuccessful.');
        }
        return true;
    }

    private function saveImageFiles($model)
    {
        try {
            $this->newFileIsUploaded();
        } catch (\Exception $e) {
            flash('Sorry!', 'Your image upload was unsuccessful.', 'warning');
            return back();
        }
        $this->saveImageFileFrom($this->getUploadedFile(), $model);
    }

    /**
     * Store the full-size photo and its thumbnail for $model from one uploaded file
     * (used when an upload carries several photos).
     */
    private function saveImageFileFrom(UploadedFile $file, $model)
    {
        $this->setImageFile($file);
        $this->setFileAttributes($model);
        try {
            $this->makeImageAndThumbnail();
        } catch (\Intervention\Image\Exceptions\DecoderException | \Intervention\Image\Exceptions\ImageDecoderException $e) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'image' => 'That file could not be read as a photo. Try a JPG or PNG.',
            ]);
        }
    }

    private function deleteExistingImages($photo)
    {
        $fullSizeImagePath = "{$photo->path}/{$photo->file_name}.{$photo->ext}";
        $this->deleteFromStorage($fullSizeImagePath);
        $thumbnailImagePath = "{$photo->path}/thumbnails/{$this->thumbnailImagePrefix}{$photo->file_name}.{$photo->ext}";
        $this->deleteFromStorage($thumbnailImagePath);
    }

    private function deleteFromStorage($path)
    {
        Storage::delete($path);
    }

    private function getFromStorage($path)
    {
        $fileFromStorage = Storage::get($path);
        return Image::decodeBinary($fileFromStorage);
    }

    private function uploadToStorage(InterventionImage $image, $path)
    {
        Storage::put(
            $path,
            (string) $this->encodeForPath($image, $path)
        );
        Storage::setVisibility(
            $path,
            'public'
        );
    }

    /**
     * Encode in the format of the file extension, at the same JPEG quality (90)
     * that Intervention 2 used by default.
     */
    private function encodeForPath(InterventionImage $image, $path)
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'webp'])) {
            return $image->encodeUsingPath($path, quality: 90);
        }

        return $image->encodeUsingPath($path);
    }

    private function rotate($photo, $degrees)
    {
        $this->allowMemoryForImages();
        // full size image
        $fullSizeFilePath = "{$photo->path}/{$photo->file_name}.{$photo->ext}";
        $fullSizeFilePathWithUpdatedFileName = "{$photo->path}/{$this->imageName}.{$photo->ext}";
        $fullsizeRotatedImageInstance = $this->rotateImage($fullSizeFilePath, $degrees);
        $this->uploadToStorage($fullsizeRotatedImageInstance, $fullSizeFilePathWithUpdatedFileName);
        // delete old version (unless the new name is the same, e.g. two rotations in one second)
        if ($fullSizeFilePath !== $fullSizeFilePathWithUpdatedFileName) {
            $this->deleteFromStorage($fullSizeFilePath);
        }
        // thumbnail image
        $thumbnailFilePath = "{$photo->path}/thumbnails/thumb-{$photo->file_name}.{$photo->ext}";
        $thumbnailFilePathWithUpdatedFileName = "{$photo->path}/thumbnails/thumb-{$this->imageName}.{$photo->ext}";
        $thumbnailRotatedImageInstance = $this->rotateImage($thumbnailFilePath, $degrees);
        $this->uploadToStorage($thumbnailRotatedImageInstance, $thumbnailFilePathWithUpdatedFileName);
        if ($thumbnailFilePath !== $thumbnailFilePathWithUpdatedFileName) {
            $this->deleteFromStorage($thumbnailFilePath);
        }
    }

    private function rotateImage($path, $degrees)
    {
        // Intervention 2 rotated counter-clockwise; Intervention 4 rotates clockwise.
        // Older photos were stored at full phone resolution: shrink before rotating (rotating
        // makes a second copy in memory).
        return $this->getFromStorage($path)
            ->scaleDown($this->maxPhotoEdge, $this->maxPhotoEdge)
            ->rotate(-$degrees);
    }
}
