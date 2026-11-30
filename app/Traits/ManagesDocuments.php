<?php

namespace App\Traits;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

trait ManagesDocuments
{
    public $destinationFolder;
    public $extension;
    public $file;
    public $fileName;
    public $filePath;

    public function setFileAttributes($fileName, $folder)
    {
        // set file attributes for report file
        $this->fileName = $fileName;
        $this->destinationFolder = $folder;
        $this->filePath = $this->destinationFolder . '/' . $this->fileName . '.' . $this->extension;
    }

    public function getUploadedFile($file)
    {
        $this->file = $file;
        $this->extension = $this->file->getClientOriginalExtension();
    }

    public function saveFileToStorage()
    {
        Storage::putFileAs($this->destinationFolder,
            $this->file,
            $this->fileName . '.' . $this->extension
        );
        // Storage::setVisibility($this->filePath, 'public');
    }

    private function getShortTermAccessToFileFromS3($document)
    {
        $fileName = "{$document->file_name}.{$document->ext}";
        $filePath = "{$document->path}/{$document->file_name}.{$document->ext}";

        return Storage::disk('s3')->temporaryUrl($filePath, now()->addMinutes(5), [
            'ResponseContentDisposition' => 'inline; filename="' . $this->convertFilenameForSafeS3Response($fileName) . '"',
        ]);
    }

    private function convertFilenameForSafeS3Response($fileName)
    {
        return iconv('UTF-8', 'ASCII//TRANSLIT', $fileName);
    }

    private function deleteDocument($document)
    {
        Storage::delete($document->path . '/' . $document->file_name . '.' . $document->ext);
    }
}
