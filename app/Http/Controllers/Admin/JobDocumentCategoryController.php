<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\JobDocumentCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin > Job Document Categories: list, add, rename and delete (only when no document uses it).
 */
class JobDocumentCategoryController extends Controller
{
    public function index()
    {
        $categories = JobDocumentCategory::withCount('documents')->orderBy('name')->get();

        return view('admin.job_document_categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('job_document_categories', 'name')],
        ], ['name.unique' => 'There is already a category with that name.']);

        $category = JobDocumentCategory::create(['name' => trim($data['name'])]);

        flash('Success!', 'Job document category ' . $category->name . ' added.');
        return redirect('/admin/jobdocumentcategories');
    }

    public function update(Request $request, JobDocumentCategory $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('job_document_categories', 'name')->ignore($category->id)],
        ], ['name.unique' => 'There is already a category with that name.']);

        $category->update(['name' => trim($data['name'])]);

        flash('Success!', 'Job document category renamed.');
        return redirect('/admin/jobdocumentcategories');
    }

    public function destroy(JobDocumentCategory $category)
    {
        if ($category->documents()->exists()) {
            flash('Not deleted', 'Documents still use ' . $category->name . '. Change their category first.', 'warning');
            return redirect('/admin/jobdocumentcategories');
        }

        $category->delete();

        flash('Success!', 'Job document category ' . $category->name . ' deleted.', 'danger');
        return redirect('/admin/jobdocumentcategories');
    }
}
