<?php
namespace App\Http\Controllers;

use App\State;
use App\Customer;
use App\WorkOrder;
use App\BranchOffice;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class CustomerController extends Controller
{
    /** Sortable columns of the Customers table: key => SQL to order by. */
    const SORTS = [
        'name' => 'customers.name',
        'location' => 'customers.city',
        'sites' => 'sites_count',
        'systems' => 'systems_count',
        'open_work_orders' => 'open_work_orders_count',
    ];

    /**
     * Customers table: name, location and counts of sites, systems and open work orders.
     * Search (q) and sort/dir come from the URL; public/js/live-filter.js reloads it in place.
     */
    public function index(Request $request)
    {
        $sortIn = TableSort::remember('customers', $request->only(['sort', 'dir']), array_keys(self::SORTS));
        $sort = array_key_exists($sortIn['sort'] ?? null, self::SORTS) ? $sortIn['sort'] : 'name';
        $dir = in_array($sortIn['dir'] ?? null, ['asc', 'desc'], true)
            ? ($sortIn['dir'] ?? null)
            : ($sort === 'name' || $sort === 'location' ? 'asc' : 'desc');

        $query = Customer::query()->withCount([
            'workOrders as open_work_orders_count' => function ($q) {
                $q->where('site_work_orders.status', 'Open');
            },
        ]);
        if (($q = trim((string) $request->input('q'))) !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('customers.name', 'like', $like)->orWhere('customers.city', 'like', $like);
            });
        }

        $customers = $query->orderByRaw(self::SORTS[$sort] . ' ' . $dir)->orderBy('customers.name')->get();
        $total = $q === '' ? $customers->count() : Customer::count();
        $states = DB::table('states')->orderBy('state')->get();

        return view('customers.index', compact('customers', 'states', 'sort', 'dir', 'total'));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|unique:customers|string|max:255',
            'address1' => 'required|string|max:255',
            'address2' => 'nullable',
            'address3' => 'nullable',
            'city' => 'required|string|max:255',
            'state_id' => 'required|string|max:10',
            'zip' => 'required|string|max:20',
            'phone' => ['nullable', new \App\Rules\PhoneNumber],
            'fax' => ['nullable', new \App\Rules\PhoneNumber],
            'web' => 'nullable',
            'email' => 'nullable|email',
            'notes' => 'nullable'
            ]);

        $customer = new Customer;
        $customer->name = $request->name;
        $customer->slug = \Illuminate\Support\Str::slug($customer->name, '-');
        $customer->address1 = $request->address1;
        $customer->address2 = $request->address2;
        $customer->address3 = $request->address3;
        $customer->city = $request->city;
        $customer->state_id = $request->state_id;
        $customer->zip = $request->zip;
        $customer->phone = $request->phone;
        $customer->fax = $request->fax;
        $customer->web = $request->web;
        $customer->email = $request->email;
        $customer->notes = $request->notes;
        $customer->added_by = Auth::id();

        $customer->save();
        flash('Success!', 'Customer created.');
        return redirect($customer->path());
    }

    public function show(Customer $customer)
    {
        $states = State::all();
        $branchOffices = BranchOffice::all();

        // Work Orders tab: filterable, sortable table of this customer's work orders.
        $workOrders = null;
        $sort = $dir = null;
        if (request()->user()->can('View Work Order')) {
            $input = request()->only(['q', 'status', 'category', 'site', 'warranty', 'billed', 'paid', 'sort', 'dir']);
            $input['customer'] = $customer->id;
            $input = TableSort::remember('customer.workorders', $input, array_keys(WorkOrder::SORTS));
            [$workOrders, $sort, $dir] = WorkOrder::listing(WorkOrder::query(), $input);
            // Pager and sort links stay on this page and keep the tab open.
            $workOrders->appends(['customer' => null, 'tab' => 'workorders']);
        }

        // Jobs and Contacts tabs (a plain list; the Jobs page has the filters).
        $jobs = request()->user()->can('View Job')
            ? $customer->jobs()->with(['site', 'contractor', 'categories'])->orderBy('site_jobs.id', 'desc')->get()
            : null;
        $contacts = request()->user()->can('View Contact') ? $customer->contacts()->get() : null;

        return view('customers.show', compact('customer', 'states', 'branchOffices', 'workOrders', 'sort', 'dir', 'jobs', 'contacts'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'address1' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state_id' => 'required',
            'zip' => 'required|string|max:20',
            'phone' => ['nullable', new \App\Rules\PhoneNumber($customer->phone)],
            'fax' => ['nullable', new \App\Rules\PhoneNumber($customer->fax)],
            'email' => 'nullable|email|max:255',
        ]);

        $customer->name = $request->name;
        $customer->slug = \Illuminate\Support\Str::slug($customer->name, '-');
        $customer->address1 = $request->address1;
        $customer->address2 = $request->address2;
        $customer->address3 = $request->address3;
        $customer->city = $request->city;
        $customer->state_id = $request->state_id;
        $customer->zip = $request->zip;
        $customer->phone = $request->phone;
        $customer->fax = $request->fax;
        $customer->web = $request->web;
        $customer->email = $request->email;
        $customer->notes = $request->notes;
        $customer->updated_by = Auth::id();

        $customer->update();
        flash('Success!', 'Customer updated.', 'success');
        return redirect($customer->path());
    }

    public function destroy(Customer $customer)
    {
        if (count($customer->sites) > 0) {
            flash('Nope!', 'Cannot delete customer, it has one or more sites.', 'warning');
            return redirect($customer->path());
        }

        $customer->delete();
        flash('Success!', 'Customer deleted.', 'danger');
        return redirect()->route('customers.index');
    }
}
