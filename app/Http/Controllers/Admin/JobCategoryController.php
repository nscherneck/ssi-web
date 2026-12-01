<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\JobCategory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin > Job Categories: list, add, rename and delete (only when no job uses it).
 */
class JobCategoryController extends Controller
{
    public function index()
    {
        $categories = JobCategory::withCount('jobs')->orderBy('name')->get();

        return view('admin.job_categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('job_categories', 'name')],
        ], ['name.unique' => 'There is already a category with that name.']);

        $category = JobCategory::createNumbered(['name' => trim($data['name'])]);

        flash('Success!', 'Job category ' . $category->name . ' added.');
        return redirect('/admin/jobcategories');
    }

    public function update(Request $request, JobCategory $jobcategory)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('job_categories', 'name')->ignore($jobcategory->id)],
        ], ['name.unique' => 'There is already a category with that name.']);

        $jobcategory->update(['name' => trim($data['name'])]);

        flash('Success!', 'Job category renamed.');
        return redirect('/admin/jobcategories');
    }

    public function destroy(JobCategory $jobcategory)
    {
        if ($jobcategory->jobs()->exists()) {
            flash('Not deleted', 'Jobs still use ' . $jobcategory->name . '. Take it off those jobs first.', 'warning');
            return redirect('/admin/jobcategories');
        }

        $jobcategory->delete();

        flash('Success!', 'Job category ' . $jobcategory->name . ' deleted.', 'danger');
        return redirect('/admin/jobcategories');
    }
}
