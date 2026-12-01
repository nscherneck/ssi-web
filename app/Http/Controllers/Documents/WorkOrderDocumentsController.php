<?php

namespace App\Http\Controllers\Documents;

use App\Document;
use App\WorkOrder;
use App\Traits\ManagesDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * File attachments on a work order (PDFs, spreadsheets, anything). Stored on S3
 * under customer-data/work_order_documents/<number>/ and listed from the documents
 * table with documentable_type App\WorkOrder. Opening one redirects to a 5 minute
 * private S3 link, like system documents.
 */
class WorkOrderDocumentsController extends \App\Http\Controllers\Controller
{
    use ManagesDocuments;

    public function store(Request $request, WorkOrder $workOrder)
    {
        $request->validate([
            'document' => 'required|file|max:51200',
            'description' => 'nullable|string|max:255',
        ]);

        $folder = 'customer-data/work_order_documents/' . $workOrder->number;
        $this->getUploadedFile($request->file('document'));
        $this->setFileAttributes($this->uniqueFileName($folder), $folder);
        $this->saveFileToStorage();

        Document::create([
            'documentable_id' => $workOrder->id,
            'documentable_type' => 'App\WorkOrder',
            'description' => $request->description,
            'path' => $this->destinationFolder,
            'file_name' => $this->fileName,
            'ext' => $this->extension,
            'added_by' => Auth::id(),
        ]);

        flash('Success!', 'File added.');

        return redirect($workOrder->path() . '?tab=files');
    }

    public function show(Document $document)
    {
        $this->workOrderFor($document);

        return redirect()->away($this->getShortTermAccessToFileFromS3($document));
    }

    public function update(Request $request, Document $document)
    {
        $workOrder = $this->workOrderFor($document);
        $request->validate(['description' => 'nullable|string|max:255']);

        $document->description = $request->description;
        $document->updated_by = Auth::id();
        $document->save();

        flash('Success!', 'Description updated.');

        return redirect($workOrder->path() . '?tab=files');
    }

    public function destroy(Document $document)
    {
        $workOrder = $this->workOrderFor($document);

        $this->deleteDocument($document);
        $document->delete();

        flash('Success!', 'File deleted.', 'danger');

        return redirect($workOrder->path() . '?tab=files');
    }

    /**
     * The uploaded file's own name, with " (2)", " (3)"... added if that name is
     * already used on this work order, so an upload never replaces another file.
     */
    protected function uniqueFileName($folder)
    {
        $base = pathinfo($this->file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'file';
        $name = $base;
        for ($n = 2; Storage::exists("{$folder}/{$name}.{$this->extension}"); $n++) {
            $name = "{$base} ({$n})";
        }

        return $name;
    }

    protected function workOrderFor(Document $document)
    {
        if ($document->documentable_type !== 'App\WorkOrder' || ! ($workOrder = WorkOrder::find($document->documentable_id))) {
            abort(404);
        }

        return $workOrder;
    }
}
