<?php
namespace App\Http\Controllers;

use App\State;
use App\Component;
use App\Manufacturer;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ManufacturersController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Sortable columns of the Manufacturers table: key => SQL to order by. */
    const SORTS = [
        'name' => 'manufacturers.name',
        'phone' => 'manufacturers.phone',
        'web' => 'manufacturers.web',
        'distributor' => 'manufacturers.distributor_login',
        'components' => 'components_count',
    ];

    /**
     * Manufacturers table: name, phone, website, distributor website and component count.
     * Search (q) and sort/dir come from the URL; public/js/live-filter.js reloads it in place.
     */
    public function index(Request $request)
    {
        $sortIn = TableSort::remember('manufacturers', $request->only(['sort', 'dir']), array_keys(self::SORTS));
        $sort = array_key_exists($sortIn['sort'] ?? null, self::SORTS) ? $sortIn['sort'] : 'name';
        $dir = in_array($sortIn['dir'] ?? null, ['asc', 'desc'], true)
            ? ($sortIn['dir'] ?? null)
            : ($sort === 'components' ? 'desc' : 'asc');

        $query = Manufacturer::query()->withCount('components');
        if (($q = trim((string) $request->input('q'))) !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('manufacturers.name', 'like', $like)
                    ->orWhere('manufacturers.web', 'like', $like)
                    ->orWhere('manufacturers.distributor_login', 'like', $like);
            });
        }

        // Blank values sort last whichever way the column is sorted.
        $column = self::SORTS[$sort];
        $blankLast = $sort === 'components' ? '' : "COALESCE({$column}, '') = '', ";
        $manufacturers = $query->orderByRaw($blankLast . $column . ' ' . $dir)->orderBy('manufacturers.name')->get();
        $total = $q === '' ? $manufacturers->count() : Manufacturer::count();
        $states = DB::table('states')->orderBy('state')->get();

        return view('manufacturers.index', compact('manufacturers', 'states', 'sort', 'dir', 'total'));
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'address1' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state_id' => 'required',
            'zip' => 'required|string|max:20',
            'phone' => ['nullable', new \App\Rules\PhoneNumber],
            'fax' => ['nullable', new \App\Rules\PhoneNumber],
            'email' => 'nullable|email|max:255',
            ]);

        $manufacturer = new Manufacturer;
        $manufacturer->name = $request->name;
        $manufacturer->address1 = $request->address1;
        $manufacturer->address2 = $request->address2;
        $manufacturer->city = $request->city;
        $manufacturer->state_id = $request->state_id;
        $manufacturer->zip = $request->zip;
        $manufacturer->phone = $request->phone;
        $manufacturer->fax = $request->fax;
        $manufacturer->web = $request->web;
        $manufacturer->distributor_login = $request->distributor_login;
        $manufacturer->email = $request->email;
        $manufacturer->notes = $request->notes;
        $manufacturer->added_by = Auth::id();

        $manufacturer->save();
        flash('Success!', 'Manufacturer added.');
        return back();
    }

    public function show(Request $request, Manufacturer $manufacturer)
    {
        // Components table: sorted by Model or Category (?sort=), remembered per user.
        $sorts = ['model' => 'model', 'component_category_id' => 'component_category_id'];
        $sortIn = TableSort::remember('manufacturer.components', $request->only(['sort', 'dir']), array_keys($sorts));
        $sort = array_key_exists($sortIn['sort'] ?? null, $sorts) ? $sortIn['sort'] : 'model';
        $components = Component::where('manufacturer_id', $manufacturer->id)
            ->orderBy($sorts[$sort])
            ->orderBy('model')
            ->get();

        $componentCategories = DB::table('component_category')->orderBy('name', 'asc')->get();
        $states = State::all();

        return view('manufacturers.show', compact('manufacturer', 'components', 'componentCategories', 'states'));
    }

    public function update(Request $request, Manufacturer $manufacturer)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'address1' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'state_id' => 'required',
            'zip' => 'required|string|max:20',
            'phone' => ['nullable', new \App\Rules\PhoneNumber($manufacturer->phone)],
            'fax' => ['nullable', new \App\Rules\PhoneNumber($manufacturer->fax)],
            'email' => 'nullable|email|max:255',
            ]);

        $manufacturer->name = $request->name;
        $manufacturer->address1 = $request->address1;
        $manufacturer->address2 = $request->address2;
        $manufacturer->city = $request->city;
        $manufacturer->state_id = $request->state_id;
        $manufacturer->zip = $request->zip;
        $manufacturer->phone = $request->phone;
        $manufacturer->fax = $request->fax;
        $manufacturer->web = $request->web;
        $manufacturer->distributor_login = $request->distributor_login;
        $manufacturer->email = $request->email;
        $manufacturer->notes = $request->notes;
        $manufacturer->updated_by = Auth::id();

        $manufacturer->save();

        flash('Success!', 'Manufacturer updated', 'success');

        return redirect()->route('manufacturer_show', [$manufacturer->id]);
    }
}
