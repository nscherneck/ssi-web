<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\JobStatus;
use App\JobTrackingStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin > Design Statuses, Fire Permit Statuses and Electrical Permit Statuses. One controller;
 * the {kind} in the URL (designstatuses, firepermitstatuses, electricalpermitstatuses) picks the list.
 */
class JobTrackingStatusController extends Controller
{
    public function index($slug)
    {
        $kind = $this->kind($slug);
        $statuses = JobTrackingStatus::where('kind', $kind)->orderBy('sort_order')->orderBy('id')->get();
        $column = JobTrackingStatus::KINDS[$kind][2];
        $counts = DB::table('site_jobs')->whereNotNull($column)->groupBy($column)
            ->selectRaw($column . ' as status_id, count(*) as total')->pluck('total', 'status_id');

        return view('admin.job_tracking_statuses.index', [
            'kind' => $kind, 'slug' => $slug, 'info' => JobTrackingStatus::KINDS[$kind],
            'statuses' => $statuses, 'counts' => $counts,
        ]);
    }

    public function store(Request $request, $slug)
    {
        $kind = $this->kind($slug);
        $data = $this->validated($request, $kind);
        $data['kind'] = $kind;
        $data['sort_order'] = (int) JobTrackingStatus::where('kind', $kind)->max('sort_order') + 1;

        $status = JobTrackingStatus::createNumbered($data);

        flash('Success!', JobTrackingStatus::KINDS[$kind][1] . ' ' . $status->name . ' added.');
        return redirect('/admin/' . $slug);
    }

    public function update(Request $request, $slug, $id)
    {
        $status = $this->status($slug, $id);
        $status->update($this->validated($request, $status->kind, $status));

        flash('Success!', JobTrackingStatus::KINDS[$status->kind][1] . ' saved.');
        return redirect('/admin/' . $slug);
    }

    public function move(Request $request, $slug, $id)
    {
        $status = $this->status($slug, $id);
        $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        $statuses = JobTrackingStatus::where('kind', $status->kind)->orderBy('sort_order')->orderBy('id')->get()->values();
        $index = $statuses->search(function ($s) use ($status) { return $s->id === $status->id; });
        $swap = $request->input('direction') === 'up' ? $index - 1 : $index + 1;

        if ($swap >= 0 && $swap < $statuses->count()) {
            $ordered = $statuses->all();
            [$ordered[$index], $ordered[$swap]] = [$ordered[$swap], $ordered[$index]];
            DB::transaction(function () use ($ordered) {
                foreach ($ordered as $position => $s) {
                    $s->update(['sort_order' => $position + 1]);
                }
            });
        }

        return redirect('/admin/' . $slug);
    }

    public function destroy($slug, $id)
    {
        $status = $this->status($slug, $id);
        if ($status->jobsQuery()->exists()) {
            flash('Not deleted', 'Jobs still have ' . $status->name . '. Change those jobs first.', 'warning');
            return redirect('/admin/' . $slug);
        }

        $status->delete();

        flash('Success!', JobTrackingStatus::KINDS[$status->kind][1] . ' ' . $status->name . ' deleted.', 'danger');
        return redirect('/admin/' . $slug);
    }

    protected function kind($slug)
    {
        $kind = JobTrackingStatus::kindFromSlug($slug);
        abort_unless($kind, 404);

        return $kind;
    }

    protected function status($slug, $id)
    {
        return JobTrackingStatus::where('kind', $this->kind($slug))->findOrFail((int) $id);
    }

    protected function validated(Request $request, $kind, ?JobTrackingStatus $status = null)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('job_tracking_statuses', 'name')->where('kind', $kind)->ignore($status ? $status->id : null),
            ],
            'color' => ['required', Rule::in(array_keys(JobStatus::COLORS))],
        ], ['name.unique' => 'There is already a status with that name.']);
        $data['name'] = trim($data['name']);

        return $data;
    }
}
