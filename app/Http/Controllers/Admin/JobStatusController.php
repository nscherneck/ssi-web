<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\JobStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin > Job Statuses: add, rename / recolor, reorder, and delete (only when no job has it).
 * The first status is the one new jobs start in and the Jobs page shows by default.
 */
class JobStatusController extends Controller
{
    public function index()
    {
        $statuses = JobStatus::withCount('jobs')->orderBy('sort_order')->orderBy('id')->get();

        return view('admin.job_statuses.index', compact('statuses'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['sort_order'] = (int) JobStatus::max('sort_order') + 1;

        $status = JobStatus::createNumbered($data);

        flash('Success!', 'Job status ' . $status->name . ' added.');
        return redirect('/admin/jobstatuses');
    }

    public function update(Request $request, JobStatus $jobstatus)
    {
        $data = $this->validated($request, $jobstatus);

        $jobstatus->color = $data['color'];
        $jobstatus->rename($data['name']);

        flash('Success!', 'Job status saved.');
        return redirect('/admin/jobstatuses');
    }

    /**
     * Move a status one place up or down the list.
     */
    public function move(Request $request, JobStatus $jobstatus)
    {
        $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        $statuses = JobStatus::orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $statuses->search(function ($s) use ($jobstatus) { return $s->id === $jobstatus->id; });
        $swap = $request->input('direction') === 'up' ? $index - 1 : $index + 1;

        if ($swap >= 0 && $swap < $statuses->count()) {
            $ordered = $statuses->all();
            [$ordered[$index], $ordered[$swap]] = [$ordered[$swap], $ordered[$index]];
            DB::transaction(function () use ($ordered) {
                foreach ($ordered as $position => $status) {
                    $status->update(['sort_order' => $position + 1]);
                }
            });
        }

        return redirect('/admin/jobstatuses');
    }

    public function destroy(JobStatus $jobstatus)
    {
        if ($jobstatus->jobs()->exists()) {
            flash('Not deleted', 'Jobs still have the status ' . $jobstatus->name . '. Change those jobs first.', 'warning');
            return redirect('/admin/jobstatuses');
        }
        if (JobStatus::count() <= 1) {
            flash('Not deleted', 'Jobs need at least one status.', 'warning');
            return redirect('/admin/jobstatuses');
        }

        $jobstatus->delete();

        flash('Success!', 'Job status ' . $jobstatus->name . ' deleted.', 'danger');
        return redirect('/admin/jobstatuses');
    }

    protected function validated(Request $request, ?JobStatus $status = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:20', Rule::unique('job_statuses', 'name')->ignore($status ? $status->id : null)],
            'color' => ['required', Rule::in(array_keys(JobStatus::COLORS))],
        ], [
            'name.unique' => 'There is already a status with that name.',
            'name.max' => 'Keep status names to 20 characters or fewer.',
        ]);
        $data['name'] = trim($data['name']);

        return $data;
    }
}
