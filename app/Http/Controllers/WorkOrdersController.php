<?php

namespace App\Http\Controllers;

use App\Support\TableSort;
use App\Customer;
use App\Document;
use App\Photo;
use App\Site;
use App\System;
use App\WorkOrder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;

class WorkOrdersController extends Controller
{
    /**
     * Query string keys used by the work order tables (here and on the customer page).
     */
    const LIST_KEYS = ['q', 'status', 'category', 'site', 'customer', 'warranty', 'billed', 'paid', 'sort', 'dir'];

    /**
     * Work Orders page: every work order, filterable and sortable. Status defaults to Open.
     */
    public function index(Request $request)
    {
        // Shows Open work orders unless another Status (or status=any) is picked.
        $input = $request->only(self::LIST_KEYS);
        $input['status'] = $input['status'] ?? 'Open';
        $input = TableSort::remember('workorders', $input, array_keys(WorkOrder::SORTS));
        [$workOrders, $sort, $dir] = WorkOrder::listing(WorkOrder::query(), $input);
        $customers = Customer::withoutGlobalScopes()->orderBy('name')->get(['id', 'name']);

        return view('workorders.index', compact('workOrders', 'sort', 'dir', 'customers'));
    }

    public function create(Request $request)
    {
        $workOrder = new WorkOrder([
            'site_id' => $request->query('site'),
            'system_id' => $request->query('system'),
        ]);

        if (! $workOrder->site_id && $workOrder->system_id && ($system = System::withoutGlobalScopes()->find($workOrder->system_id))) {
            $workOrder->site_id = $system->site_id;
        }

        $customerId = $request->query('customer')
            ?: optional(Site::withoutGlobalScopes()->find($workOrder->site_id))->customer_id;

        return view('workorders.create', array_merge(
            compact('workOrder', 'customerId'),
            $this->formChoices()
        ));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['added_by'] = Auth::id();

        // Two people saving at the same moment could pick the same number; the unique
        // index stops the second one, so try again with the next number.
        for ($attempt = 1; ; $attempt++) {
            try {
                $workOrder = WorkOrder::create($data);
                break;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 5) {
                    throw $e;
                }
            }
        }

        flash('Success!', 'Work order ' . $workOrder->number . ' created.');

        return redirect($workOrder->path());
    }

    public function show(WorkOrder $workOrder)
    {
        $photos = Photo::where('photoable_type', 'App\WorkOrder')
            ->where('photoable_id', $workOrder->id)
            ->orderBy('created_at', 'desc')
            ->get();
        $documents = Document::where('documentable_type', 'App\WorkOrder')
            ->where('documentable_id', $workOrder->id)
            ->orderBy('created_at', 'desc')
            ->get();
        $history = Activity::forSubject($workOrder)->with('causer')->latest('id')->get();

        $contacts = request()->user()->can('View Contact') ? $workOrder->contacts()->get() : null;

        return view('workorders.show', compact('workOrder', 'photos', 'documents', 'history', 'contacts'));
    }

    public function edit(WorkOrder $workOrder)
    {
        $customerId = optional($workOrder->site)->customer_id;

        return view('workorders.edit', array_merge(
            compact('workOrder', 'customerId'),
            $this->formChoices()
        ));
    }

    public function update(Request $request, WorkOrder $workOrder)
    {
        $data = $this->validated($request, true);
        $data['updated_by'] = Auth::id();

        $workOrder->update($data);

        flash('Success!', 'Work order updated.');

        return redirect($workOrder->path());
    }

    /**
     * Quick status change from the work order page.
     */
    public function updateStatus(Request $request, WorkOrder $workOrder)
    {
        $request->validate(['status' => ['required', Rule::in(WorkOrder::STATUSES)]]);

        $workOrder->update(['status' => $request->status, 'updated_by' => Auth::id()]);

        flash('Success!', 'Status set to ' . $workOrder->status . '.');

        return redirect($workOrder->path());
    }

    public function destroy(WorkOrder $workOrder)
    {
        if (Photo::where('photoable_type', 'App\WorkOrder')->where('photoable_id', $workOrder->id)->exists()
            || Document::where('documentable_type', 'App\WorkOrder')->where('documentable_id', $workOrder->id)->exists()) {
            flash('Not deleted', 'Delete its photos and files first.', 'warning');

            return redirect($workOrder->path());
        }

        $customer = $workOrder->customer;
        $workOrder->delete();

        flash('Success!', 'Work order ' . $workOrder->number . ' deleted.', 'danger');

        return redirect($customer ? $customer->path() . '?tab=workorders' : '/workorders');
    }

    protected function validated(Request $request, $editing = false)
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer', Rule::exists('sites', 'id')],
            'system_id' => [
                'nullable', 'integer',
                Rule::exists('systems', 'id')->where('site_id', (int) $request->input('site_id')),
            ],
            'category' => ['required', Rule::in(WorkOrder::CATEGORIES)],
            'status' => [$editing ? 'required' : 'nullable', Rule::in(WorkOrder::STATUSES)],
            'scope' => ['required', 'string', 'max:20000'],
            'customer_order' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['nullable', 'string', 'max:20000'],
            'work_performed' => ['nullable', 'string', 'max:20000'],
        ], [
            'system_id.exists' => 'That system is not at the chosen site.',
        ]);

        $data['status'] = $data['status'] ?? 'Open';
        foreach (['warranty', 'billed', 'paid'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }

    /**
     * Customers, sites and systems for the linked pickers on the form.
     */
    protected function formChoices()
    {
        $customers = Customer::withoutGlobalScopes()->orderBy('name')->get(['id', 'name']);
        $sites = Site::withoutGlobalScopes()->setEagerLoads([])->orderBy('name')->get(['id', 'customer_id', 'name']);
        $systems = System::withoutGlobalScopes()->setEagerLoads([])->orderBy('name')->get(['id', 'site_id', 'name']);

        return [
            'customers' => $customers,
            'sitesJson' => $sites->map(function ($s) { return [$s->id, $s->customer_id, $s->name]; })->values(),
            'systemsJson' => $systems->map(function ($s) { return [$s->id, $s->site_id, $s->name]; })->values(),
        ];
    }
}
