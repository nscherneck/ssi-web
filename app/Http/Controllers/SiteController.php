<?php
namespace App\Http\Controllers;

use App\Site;
use App\State;
use App\Customer;
use App\SystemType;
use App\WorkOrder;
use App\BranchOffice;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class SiteController extends Controller
{
    /** Sortable columns of the Sites table: key => SQL to order by. */
    const SORTS = [
        'customer' => '(SELECT name FROM customers WHERE customers.id = sites.customer_id)',
        'site' => 'sites.name',
        'address' => 'sites.address1',
        'city' => 'sites.city',
        'state' => '(SELECT abbreviated FROM states WHERE states.id = sites.state_id)',
        'zip' => 'sites.zip',
        'systems' => 'systems_count',
    ];

    /**
     * Sites table and map. Filters (q, customer, state, branch, systems) and sort/dir come from
     * the URL; public/js/live-filter.js reloads the table in place and the map follows it.
     */
    public function index(Request $request)
    {
        $sortIn = TableSort::remember('sites', $request->only(['sort', 'dir']), array_keys(self::SORTS));
        $sort = array_key_exists($sortIn['sort'] ?? null, self::SORTS) ? $sortIn['sort'] : 'customer';
        $dir = in_array($sortIn['dir'] ?? null, ['asc', 'desc'], true)
            ? ($sortIn['dir'] ?? null)
            : ($sort === 'systems' ? 'desc' : 'asc');

        $query = Site::query()->withCount('systems')->with(['customer', 'state']);
        if (($q = trim((string) $request->input('q'))) !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('sites.name', 'like', $like)
                    ->orWhere('sites.address1', 'like', $like)
                    ->orWhere('sites.city', 'like', $like)
                    ->orWhere('sites.zip', 'like', $like)
                    ->orWhereIn('sites.customer_id', function ($sub) use ($like) {
                        $sub->select('id')->from('customers')->where('name', 'like', $like);
                    });
            });
        }
        // Customer is one id; State and Servicing Branch take one id or a list (state[]=1&state[]=4).
        foreach (['customer' => 'customer_id', 'state' => 'state_id', 'branch' => 'branch_office_id'] as $key => $column) {
            $picked = array_values(array_filter(array_map('intval', array_filter((array) $request->input($key), 'is_scalar'))));
            if ($picked) {
                $query->whereIn('sites.' . $column, $picked);
            }
        }
        if ($request->input('systems') === 'yes') {
            $query->has('systems');
        } elseif ($request->input('systems') === 'no') {
            $query->doesntHave('systems');
        }

        $sites = $query->orderByRaw(self::SORTS[$sort] . ' ' . $dir)->orderBy('sites.name')->get();
        $total = Site::count();

        // Choices for the filter selects: only customers and states that have sites.
        $customers = Customer::withoutGlobalScopes()->whereIn('id', Site::select('customer_id'))->orderBy('name')->get(['id', 'name']);
        $states = State::whereIn('id', Site::select('state_id'))->orderBy('state')->get();
        $branchOffices = BranchOffice::orderBy('name')->get();

        // The map shows every site and hides the ones the filters leave out.
        $mapSites = Site::with(['customer' => function ($c) { $c->withoutGlobalScopes(); }])->get(['id', 'customer_id', 'name', 'lat', 'lon']);

        return view('sites.index', compact('sites', 'sort', 'dir', 'total', 'customers', 'states', 'branchOffices', 'mapSites'));
    }

    public function show(Site $site)
    {
        $states = State::all();
        $branchOffices = BranchOffice::all();
        $systemTypes = SystemType::orderBy('type')->get();
        $contacts = request()->user()->can('View Contact') ? $site->contacts()->get() : null;

        // Work Orders tab: filterable, sortable table of this site's work orders.
        $workOrders = null;
        $sort = $dir = null;
        if (request()->user()->can('View Work Order')) {
            $input = request()->only(['q', 'status', 'category', 'warranty', 'billed', 'paid', 'sort', 'dir']);
            $input['site'] = $site->id;
            $input = TableSort::remember('site.workorders', $input, array_keys(WorkOrder::SORTS));
            [$workOrders, $sort, $dir] = WorkOrder::listing(WorkOrder::query(), $input);
            // Pager and sort links stay on this page and keep the tab open.
            $workOrders->appends(['site' => null, 'tab' => 'workorders']);
        }

        // Jobs tab (a plain list; the Jobs page has the filters).
        $jobs = request()->user()->can('View Job')
            ? $site->jobs()->with(['site', 'contractor', 'categories'])->orderBy('site_jobs.id', 'desc')->get()
            : null;

        return view('sites.show', compact(
            'site',
            'states',
            'branchOffices',
            'systemTypes',
            'contacts',
            'workOrders',
            'sort',
            'dir',
            'jobs'
        ));
    }

    /**
     * The sites closest to a point (the user's current location), as JSON for the
     * "Nearest Sites" panel on the activity page. Distance is straight-line (haversine),
     * in miles, computed in MySQL from the sites' lat/lon columns.
     */
    public function nearest(Request $request)
    {
        $this->validate($request, [
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        $lat = (float) $request->input('lat');
        $lon = (float) $request->input('lon');

        // Earth radius 3958.8 miles. LEAST() keeps rounding from pushing ACOS past 1.
        $distance = '3958.8 * ACOS(LEAST(1, '
            . 'COS(RADIANS(?)) * COS(RADIANS(sites.lat)) * COS(RADIANS(sites.lon) - RADIANS(?))'
            . ' + SIN(RADIANS(?)) * SIN(RADIANS(sites.lat))))';

        $sites = Site::hasCoordinates()
            ->select('sites.*')
            ->selectRaw($distance . ' AS distance_miles', [$lat, $lon, $lat])
            ->orderBy('distance_miles')
            ->take(5)
            ->get();

        return response()->json([
            'sites' => $sites->map(function ($site) {
                return [
                    'name'          => $site->name,
                    'path'          => $site->path(),
                    'city'          => $site->city,
                    'state'         => $site->state ? $site->state->abbreviated : null,
                    'customer'      => $site->customer ? $site->customer->name : null,
                    'customer_path' => $site->customer ? $site->customer->path() : null,
                    'lat'           => trim($site->lat),
                    'lon'           => trim($site->lon),
                    'distance'      => round((float) $site->distance_miles, 1),
                ];
            })->values(),
            'missing_coordinates' => Site::count() - Site::hasCoordinates()->count(),
        ]);
    }

    public function store(Request $request, Customer $customer)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'address1' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state_id' => 'required',
            'zip' => 'required|string|max:20',
            'branch_office_id' => 'required',
            'phone' => ['nullable', new \App\Rules\PhoneNumber],
            'fax' => ['nullable', new \App\Rules\PhoneNumber],
        ]);

        $site = new Site;
        $site->customer_id = $customer->id;
        $site->name = $request->name;
        $site->slug = \Illuminate\Support\Str::slug($site->name, '-');
        $site->address1 = $request->address1;
        $site->address2 = $request->address2;
        $site->city = $request->city;
        $site->state_id = $request->state_id;
        $site->zip = $request->zip;
        $site->branch_office_id = $request->branch_office_id;
        $site->lat = $request->lat;
        $site->lon = $request->lon;
        $site->phone = $request->phone;
        $site->fax = $request->fax;
        $site->notes = $request->notes;
        $site->added_by = Auth::id();

        $site->save();
        flash('Success!', 'Site created.');
        return redirect($site->path());
    }

    public function update(Request $request, Site $site)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'address1' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state_id' => 'required',
            'zip' => 'required|string|max:20',
            'branch_office_id' => 'required',
            'phone' => ['nullable', new \App\Rules\PhoneNumber($site->phone)],
            'fax' => ['nullable', new \App\Rules\PhoneNumber($site->fax)],
            ]);

        $site->name = $request->name;
        $site->slug = \Illuminate\Support\Str::slug($site->name, '-');
        $site->address1 = $request->address1;
        $site->address2 = $request->address2;
        $site->city = $request->city;
        $site->state_id = $request->state_id;
        $site->zip = $request->zip;
        $site->branch_office_id = $request->branch_office_id;
        $site->lat = $request->lat;
        $site->lon = $request->lon;
        $site->phone = $request->phone;
        $site->fax = $request->fax;
        $site->notes = $request->notes;
        $site->updated_by = Auth::id();

        $site->update();
        flash('Success!', 'Site updated.', 'success');
        return redirect($site->path());
    }

    public function destroy(Site $site)
    {
        if (count($site->systems) > 0) {
            flash('Nope!', 'Cannot delete site, it has one or more systems.', 'warning');
            return redirect($site->path());
        }

        $customer = Customer::find($site->customer_id);
        $site->delete();
        flash('Success!', 'Site deleted.', 'danger');
        return redirect($customer->path());
    }
}
