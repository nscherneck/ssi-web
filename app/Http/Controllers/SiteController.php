<?php
namespace App\Http\Controllers;

use App\Site;
use App\Photo;
use App\State;
use App\Customer;
use App\SystemType;
use App\BranchOffice;
use App\Filters\SiteFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;

class SiteController extends Controller
{
    public function index(SiteFilter $filters)
    {
        // System eager-loads its tests and components by default; the map pop-up only
        // needs each system's name and type.
        $sites = $this->getSites($filters)->withCount('systems')
            ->with(['customer', 'state', 'systems' => function ($systems) {
                $systems->setEagerLoads([])->with('systemType')->orderBy('name');
            }])
            ->orderBy('id', 'desc')
            ->get();

        // Newest photo of any system at each site, for the map pop-up: [site_id => Photo].
        $sitePhotos = Photo::select('photos.*', 'systems.site_id as photo_site_id')
            ->join('systems', 'systems.id', '=', 'photos.photoable_id')
            ->whereIn('photos.id', function ($query) use ($sites) {
                $query->selectRaw('max(p.id)')
                    ->from('photos as p')
                    ->join('systems as s', 's.id', '=', 'p.photoable_id')
                    ->where('p.photoable_type', 'App\\System')
                    ->whereIn('s.site_id', $sites->pluck('id')->all() ?: [0])
                    ->groupBy('s.site_id');
            })
            ->get()
            ->keyBy('photo_site_id');

        return view('sites.index', compact('sites', 'sitePhotos'));
    }

    public function show(Site $site)
    {
        $states = State::all();
        $branchOffices = BranchOffice::all();
        $systemTypes = SystemType::orderBy('type')->get();

        return view('sites.show', compact(
            'site',
            'states',
            'branchOffices',
            'systemTypes'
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
            'branch_office_id' => 'required'
        ]);

        $site = new Site;
        $site->customer_id = $customer->id;
        $site->name = $request->name;
        $site->slug = str_slug($site->name, '-');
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
            ]);

        $site->name = $request->name;
        $site->slug = str_slug($site->name, '-');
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
    
    public function getSites($filters)
    {
        return Site::filter($filters);
    }
}
