<?php
namespace App\Http\Controllers;

use App\System;
use App\Component;
use App\Customer;
use App\Document;
use App\Photo;
use App\Manufacturer;
use DB;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;

class ComponentController extends Controller
{
    public function store(Manufacturer $manufacturer, Request $request)
    {
        $this->validate($request, [
            'model' => 'required',
            'component_category_id' => 'required',
            'description' => 'required'
        ]);

        $component = new Component;
        $component->manufacturer_id = $manufacturer->id;
        $component->model = $request->model;
        $component->component_category_id = $request->component_category_id;
        $component->description = $request->description;
        $component->discontinued = $request->discontinued == null ? 0 : 1;
        $component->notes = $request->notes;

        $component->save();
        flash('Success!', 'Component created.', 'success');
        return redirect($component->path());
    }

    public function getModelForAttachComponentModal(Request $request)
    {
        // ajax call for model form select
        $manufacturer = Manufacturer::find($request->manufacturer_id);
        $components = $manufacturer->components()
            ->orderBy('model', 'desc')
            ->get();

        return $components;
    }

    public function attach(Request $request, System $system)
    {
        $system->attachComponent($request->component_id, $request->quantity, $request->name);

        flash('Success!', 'Component attached.');
        return redirect($system->path() . '?tab=components');
    }

    public function detach(System $system, $attachedComponentPivotId)
    {
        $system->detachComponent($attachedComponentPivotId);

        flash('Success!', 'Component removed.', 'success');
        return redirect($system->path() . '?tab=components');
    }

    /** Sortable columns of the Where It's Installed table: key => SQL to order by. */
    const INSTALLED_SORTS = [
        'customer' => 'customers.name',
        'site' => 'sites.name',
        'system' => 'systems.name',
        'name' => 'components_systems.name',
        'quantity' => 'components_systems.quantity',
    ];

    /**
     * Rows of the Where It's Installed table on the component page: one per attachment to a
     * system, with its customer and site. Filters: q (customer, site, system or name), customer.
     *
     * @return array [rows, sort, dir]
     */
    protected function installedListing(Component $component, Request $request)
    {
        $sortIn = TableSort::remember('component.installed', $request->only(['sort', 'dir']), array_keys(self::INSTALLED_SORTS));
        $sort = array_key_exists($sortIn['sort'] ?? null, self::INSTALLED_SORTS) ? $sortIn['sort'] : 'customer';
        $dir = in_array($sortIn['dir'] ?? null, ['asc', 'desc'], true)
            ? ($sortIn['dir'] ?? null)
            : ($sort === 'quantity' ? 'desc' : 'asc');

        $query = DB::table('components_systems')
            ->join('systems', 'systems.id', '=', 'components_systems.system_id')
            ->join('sites', 'sites.id', '=', 'systems.site_id')
            ->join('customers', 'customers.id', '=', 'sites.customer_id')
            ->where('components_systems.component_id', $component->id)
            ->select([
                'components_systems.id', 'components_systems.name', 'components_systems.quantity',
                'systems.id as system_id', 'systems.name as system_name',
                'sites.id as site_id', 'sites.name as site_name',
                'customers.id as customer_id', 'customers.name as customer_name',
            ]);
        if (($q = trim((string) $request->input('q'))) !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                $w->where('customers.name', 'like', $like)
                    ->orWhere('sites.name', 'like', $like)
                    ->orWhere('systems.name', 'like', $like)
                    ->orWhere('components_systems.name', 'like', $like);
            });
        }
        if ($request->filled('customer')) {
            $query->where('customers.id', (int) $request->input('customer'));
        }

        $rows = $query->orderByRaw(self::INSTALLED_SORTS[$sort] . ' ' . $dir)
            ->orderBy('customers.name')->orderBy('sites.name')->orderBy('systems.name')
            ->get();

        return [$rows, $sort, $dir];
    }

    public function show(Request $request, Component $component)
    {
        $documents = Document::orderBy('file_name', 'desc')
            ->where('documentable_id', $component->id)
            ->where('documentable_type', 'App\Component')
            ->get();
        $photos = $component->photos()->orderBy('created_at', 'desc')->get();

        // System photos from every system this component is installed in,
        // kept separate from the component's own photos. Paginated because
        // a common part can be in many systems.
        $installedSystemIds = $component->systems()->pluck('systems.id')->unique()->values()->all();
        $installedPhotos = Photo::where('photoable_type', 'App\System')
            ->whereIn('photoable_id', $installedSystemIds ?: [0])
            ->with('photoable.site.customer')
            ->orderBy('created_at', 'desc')
            ->paginate(24, ['*'], 'installed_page')
            ->appends(['tab' => 'installed-photos']);
        [$installed, $installedSort, $installedDir] = $this->installedListing($component, $request);
        $installedTotal = DB::table('components_systems')->where('component_id', $component->id)->count();
        $installedCustomers = Customer::withoutGlobalScopes()
            ->whereIn('id', DB::table('components_systems')
                ->join('systems', 'systems.id', '=', 'components_systems.system_id')
                ->join('sites', 'sites.id', '=', 'systems.site_id')
                ->where('components_systems.component_id', $component->id)
                ->select('sites.customer_id'))
            ->orderBy('name')->get(['id', 'name']);
        $componentCategories = DB::table('component_category')
            ->orderBy('name', 'asc')
            ->get();
        return view(
            'components.show',
            compact(
                'component',
                'documents',
                'photos',
                'installedPhotos',
                'installed',
                'installedSort',
                'installedDir',
                'installedTotal',
                'installedCustomers',
                'componentCategories'
            )
        );
    }

    public function update(Request $request, Component $component)
    {
        $component->model = $request->model;
        $component->description = $request->description;
        $component->component_category_id = $request->component_category_id;
        $component->discontinued = $request->discontinued;
        $component->notes = $request->notes;
        $component->save();

        flash('Success!', 'Component updated.', 'success');
        return redirect()->route('component_show', [$component->id]);
    }


    public function destroy(Component $component)
    {
        DB::table('components_systems')
            ->where('component_id', $component->id)
            ->delete();
        // DOCUMENT DELETION IS NOT COMPLETE, NEED TO ALSO DELETE FILE FROM STORAGE..
        Document::where('documentable_id', $component->id)
            ->where('documentable_type', 'App\Component')
            ->delete();
        // Delete this component's photos and their files on S3.
        foreach ($component->photos as $photo) {
            Storage::delete([
                "{$photo->path}/{$photo->file_name}.{$photo->ext}",
                "{$photo->path}/thumbnails/thumb-{$photo->file_name}.{$photo->ext}",
            ]);
            $photo->delete();
        }
        $manufacturer = $component->manufacturer;
        $component->delete();
        flash('Success!', 'Component deleted.', 'danger');
        return redirect()->route('manufacturer_show', [$manufacturer->id]);
    }
}
