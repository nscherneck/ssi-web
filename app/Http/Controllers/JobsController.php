<?php

namespace App\Http\Controllers;

use App\Support\TableSort;
use App\Contractor;
use App\Customer;
use App\Job;
use App\JobCategory;
use App\JobStatus;
use App\JobTrackingStatus;
use App\Site;
use App\System;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class JobsController extends Controller
{
    const LIST_KEYS = [
        'q', 'status', 'category', 'contractor', 'customer', 'site',
        'design_work', 'design', 'fire_permit', 'electrical_permit', 'sort', 'dir',
    ];

    /**
     * Jobs page: every job, filterable and sortable. Shows every status unless one is picked
     * (old links with status=any still work).
     */
    public function index(Request $request)
    {
        $input = TableSort::remember('jobs', $request->only(self::LIST_KEYS), array_keys(Job::SORTS));

        [$jobs, $sort, $dir] = Job::listing(Job::query(), $input);
        $customers = Customer::withoutGlobalScopes()->orderBy('name')->get(['id', 'name']);
        $contractors = Contractor::orderBy('name')->get(['id', 'name']);
        $categories = JobCategory::orderBy('name')->get(['id', 'name']);

        $trackingStatuses = collect(array_keys(JobTrackingStatus::KINDS))
            ->mapWithKeys(function ($kind) { return [$kind => JobTrackingStatus::ofKind($kind)]; });

        return view('jobs.index', compact('jobs', 'sort', 'dir', 'customers', 'contractors', 'categories', 'trackingStatuses'));
    }

    public function create(Request $request)
    {
        $job = new Job([
            'site_id' => $request->query('site'),
            'system_id' => $request->query('system'),
            'contractor_id' => $request->query('contractor'),
            'status' => JobStatus::defaultName(),
        ]);
        if (! $job->site_id && $job->system_id && ($system = System::withoutGlobalScopes()->find($job->system_id))) {
            $job->site_id = $system->site_id;
        }
        $customerId = $request->query('customer')
            ?: optional(Site::withoutGlobalScopes()->find($job->site_id))->customer_id;
        $categoryIds = [];

        return view('jobs.create', array_merge(compact('job', 'customerId', 'categoryIds'), $this->formChoices()));
    }

    public function store(Request $request)
    {
        [$data, $categoryIds] = $this->validated($request);
        $data['added_by'] = Auth::id();

        $job = Job::create($data);
        $job->categories()->sync($categoryIds);

        flash('Success!', 'Job ' . $job->job_number . ' created.');
        return redirect($job->path());
    }

    public function show(Job $job)
    {
        $history = Activity::forSubject($job)->with('causer')->latest('id')->get();
        $documents = $job->documents()->with(['category', 'addedBy', 'updatedBy'])->get();
        $documentCategories = \App\JobDocumentCategory::orderBy('name')->get();

        return view('jobs.show', compact('job', 'history', 'documents', 'documentCategories'));
    }

    public function edit(Job $job)
    {
        $customerId = optional($job->site)->customer_id;
        $categoryIds = $job->categories()->pluck('job_categories.id')->all();

        return view('jobs.edit', array_merge(compact('job', 'customerId', 'categoryIds'), $this->formChoices()));
    }

    public function update(Request $request, Job $job)
    {
        [$data, $categoryIds] = $this->validated($request, $job);
        $data['updated_by'] = Auth::id();

        $job->update($data);
        $job->categories()->sync($categoryIds);

        flash('Success!', 'Job updated.');
        return redirect($job->path());
    }

    public function updateStatus(Request $request, Job $job)
    {
        $request->validate(['status' => ['required', Rule::in(JobStatus::names())]]);
        $job->update(['status' => $request->status, 'updated_by' => Auth::id()]);

        flash('Success!', 'Status set to ' . $job->status . '.');
        return redirect($job->path());
    }

    public function destroy(Job $job)
    {
        if ($job->documents()->exists()) {
            flash('Not deleted', 'Delete its documents first.', 'warning');

            return redirect($job->path());
        }

        $customer = $job->customer;
        $job->categories()->detach();
        $job->delete();

        flash('Success!', 'Job ' . $job->job_number . ' deleted.', 'danger');
        return redirect($customer ? $customer->path() . '?tab=jobs' : '/jobs');
    }

    /**
     * Returns [job fields, category ids].
     */
    protected function validated(Request $request, ?Job $job = null)
    {
        $data = $request->validate([
            'job_number' => [
                'required', 'string', 'max:50',
                Rule::unique('site_jobs', 'job_number')->ignore($job ? $job->id : null),
            ],
            'site_id' => ['required', 'integer', Rule::exists('sites', 'id')],
            'system_id' => [
                'nullable', 'integer',
                Rule::exists('systems', 'id')->where('site_id', (int) $request->input('site_id')),
            ],
            'contractor_id' => ['nullable', 'integer', Rule::exists('contractors', 'id')],
            'status' => ['required', Rule::in(JobStatus::names())],
            'scope' => ['nullable', 'string', 'max:20000'],
            'design_status_id' => ['nullable', 'integer', Rule::exists('job_tracking_statuses', 'id')->where('kind', 'design')],
            'fire_permit_status_id' => ['nullable', 'integer', Rule::exists('job_tracking_statuses', 'id')->where('kind', 'fire_permit')],
            'electrical_permit_status_id' => ['nullable', 'integer', Rule::exists('job_tracking_statuses', 'id')->where('kind', 'electrical_permit')],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', Rule::exists('job_categories', 'id')],
        ], [
            'job_number.unique' => 'Another job already has that job number.',
            'system_id.exists' => 'That system is not at the chosen site.',
        ]);

        // Design Status only applies to jobs with design work.
        $data['design_work'] = $request->boolean('design_work');
        if (! $data['design_work']) {
            $data['design_status_id'] = null;
        }
        $categoryIds = array_map('intval', $data['categories'] ?? []);
        unset($data['categories']);
        $data['job_number'] = trim($data['job_number']);

        return [$data, $categoryIds];
    }

    protected function formChoices()
    {
        $customers = Customer::withoutGlobalScopes()->orderBy('name')->get(['id', 'name']);
        $sites = Site::withoutGlobalScopes()->setEagerLoads([])->orderBy('name')->get(['id', 'customer_id', 'name']);
        $systems = System::withoutGlobalScopes()->setEagerLoads([])->orderBy('name')->get(['id', 'site_id', 'name']);

        return [
            'customers' => $customers,
            'contractors' => Contractor::orderBy('name')->get(['id', 'number', 'name']),
            'categories' => JobCategory::orderBy('name')->get(['id', 'name']),
            'trackingStatuses' => collect(array_keys(JobTrackingStatus::KINDS))
                ->mapWithKeys(function ($kind) { return [$kind => JobTrackingStatus::ofKind($kind)]; }),
            'sitesJson' => $sites->map(function ($s) { return [$s->id, $s->customer_id, $s->name]; })->values(),
            'systemsJson' => $systems->map(function ($s) { return [$s->id, $s->site_id, $s->name]; })->values(),
        ];
    }
}
