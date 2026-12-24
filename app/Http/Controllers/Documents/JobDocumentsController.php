<?php

namespace App\Http\Controllers\Documents;

use App\Job;
use App\JobDocument;
use App\Traits\ManagesDocuments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Documents on a job, each with an optional category. New files are stored on S3 under
 * customer-data/job_documents/<job id>/ (older ones stay in job_bid_documents/, the
 * path is saved per row). Opening one redirects to a 5 minute private S3 link.
 * Adding, editing and deleting need "Edit Job".
 */
class JobDocumentsController extends \App\Http\Controllers\Controller
{
    use ManagesDocuments;

    public function store(Request $request, Job $job)
    {
        $request->validate(['document' => 'required|file|max:51200'] + $this->fieldRules());

        $folder = 'customer-data/job_documents/' . $job->id;
        $this->getUploadedFile($request->file('document'));
        $this->setFileAttributes($this->uniqueFileName($folder), $folder);
        $this->saveFileToStorage();

        JobDocument::create([
            'job_id' => $job->id,
            'job_document_category_id' => $request->input('job_document_category_id') ?: null,
            'description' => $request->description,
            'path' => $this->destinationFolder,
            'file_name' => $this->fileName,
            'ext' => $this->extension,
            'added_by' => Auth::id(),
        ]);

        flash('Success!', 'Document added.');

        return redirect($job->path() . '?tab=documents');
    }

    public function show(JobDocument $document)
    {
        $this->jobFor($document);

        return redirect()->away($this->getShortTermAccessToFileFromS3($document));
    }

    public function update(Request $request, JobDocument $document)
    {
        $job = $this->jobFor($document);
        $request->validate($this->fieldRules());

        $document->description = $request->description;
        $document->job_document_category_id = $request->input('job_document_category_id') ?: null;
        $document->updated_by = Auth::id();
        $document->save();

        flash('Success!', 'Document updated.');

        return redirect($job->path() . '?tab=documents');
    }

    public function destroy(JobDocument $document)
    {
        $job = $this->jobFor($document);

        $this->deleteDocument($document);
        $document->delete();

        flash('Success!', 'Document deleted.', 'danger');

        return redirect($job->path() . '?tab=documents');
    }

    protected function fieldRules()
    {
        return [
            'description' => 'nullable|string|max:255',
            'job_document_category_id' => ['nullable', 'integer', Rule::exists('job_document_categories', 'id')],
        ];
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

    protected function jobFor(JobDocument $document)
    {
        return $document->job ?: abort(404);
    }
}
