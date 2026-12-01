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

    private function makeImageAndThumbnail()
    {
        $filePath = $this->file->getRealPath();
        // Images are rotated upright from their EXIF data when they are read.
        $fullSizeImageInstance = Image::decodePath($filePath);
        $fullSizeImagePath = "{$this->destinationFullSizeImageFolder}/{$this->imageName}.{$this->extension}";
        $thumbnailImageInstance = Image::decodePath($filePath)->resize(
            $this->thumbnailImageWidth,
            $this->thumbnailImageHeight
        );
        $thumbnailImagePath = "{$this->destinationThumbnailImageFolder}/{$this->thumbnailImagePrefix}{$this->imageName}.{$this->extension}";

        $this->uploadFullSizeImage($fullSizeImageInstance, $fullSizeImagePath);
        $this->uploadThumbnailImage($thumbnailImageInstance, $thumbnailImagePath);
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
        $file = $this->getUploadedFile();
        $this->setImageFile($file);
        $this->setFileAttributes($model);
        $this->makeImageAndThumbnail();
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
        return $this->getFromStorage($path)->rotate(-$degrees);
    }
}
