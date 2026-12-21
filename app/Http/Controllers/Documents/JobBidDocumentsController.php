<?php

namespace App\Http\Controllers\Documents;

use App\BidDocument;
use App\Job;
use App\Traits\ManagesDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Bid documents on a job. Stored on S3 under customer-data/job_bid_documents/<job id>/
 * and listed from job_bid_documents. Opening one redirects to a 5 minute private S3
 * link, like work order files. Adding, editing and deleting need "Edit Job".
 */
class JobBidDocumentsController extends \App\Http\Controllers\Controller
{
    use ManagesDocuments;

    public function store(Request $request, Job $job)
    {
        $request->validate([
            'document' => 'required|file|max:51200',
            'description' => 'nullable|string|max:255',
        ]);

        $folder = 'customer-data/job_bid_documents/' . $job->id;
        $this->getUploadedFile($request->file('document'));
        $this->setFileAttributes($this->uniqueFileName($folder), $folder);
        $this->saveFileToStorage();

        BidDocument::create([
            'job_id' => $job->id,
            'description' => $request->description,
            'path' => $this->destinationFolder,
            'file_name' => $this->fileName,
            'ext' => $this->extension,
            'added_by' => Auth::id(),
        ]);

        flash('Success!', 'Bid document added.');

        return redirect($job->path() . '?tab=bids');
    }

    public function show(BidDocument $document)
    {
        $this->jobFor($document);

        return redirect()->away($this->getShortTermAccessToFileFromS3($document));
    }

    public function update(Request $request, BidDocument $document)
    {
        $job = $this->jobFor($document);
        $request->validate(['description' => 'nullable|string|max:255']);

        $document->description = $request->description;
        $document->updated_by = Auth::id();
        $document->save();

        flash('Success!', 'Description updated.');

        return redirect($job->path() . '?tab=bids');
    }

    public function destroy(BidDocument $document)
    {
        $job = $this->jobFor($document);

        $this->deleteDocument($document);
        $document->delete();

        flash('Success!', 'Bid document deleted.', 'danger');

        return redirect($job->path() . '?tab=bids');
    }

    /**
     * The uploaded file's own name, with " (2)", " (3)"... added if that name is
     * already used on this job, so an upload never replaces another file.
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

    protected function jobFor(BidDocument $document)
    {
        return $document->job ?: abort(404);
    }
}
