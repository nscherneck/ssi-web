<?php

namespace App\Http\Controllers;

use App\Contact;
use App\Contractor;
use App\Job;
use App\State;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContractorsController extends Controller
{
    /**
     * Contractors table: search (q), state, and sortable columns.
     */
    public function index(Request $request)
    {
        $sortIn = TableSort::remember('contractors', $request->only(['sort', 'dir']), array_keys(Contractor::SORTS));
        $sort = array_key_exists($sortIn['sort'] ?? null, Contractor::SORTS) ? $sortIn['sort'] : 'name';
        $dir = in_array($sortIn['dir'] ?? null, ['asc', 'desc'], true)
            ? ($sortIn['dir'] ?? null)
            : (in_array($sort, ['contacts', 'jobs']) ? 'desc' : 'asc');

        $query = Contractor::query()->with('state')->withCount(['contacts', 'jobs']);
        if (($q = trim((string) $request->input('q'))) !== '') {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            $query->where(function ($w) use ($like) {
                foreach (['number', 'name', 'city', 'phone', 'email'] as $col) {
                    $w->orWhere('contractors.' . $col, 'like', $like);
                }
            });
        }
        if ($state = $request->input('state')) {
            $query->where('contractors.state_id', (int) $state);
        }

        $contractors = $query->orderByRaw(Contractor::SORTS[$sort] . ' ' . $dir)->orderBy('contractors.name')
            ->paginate(50)->withQueryString();
        $total = Contractor::count();
        $states = State::whereIn('id', Contractor::query()->select('state_id'))->orderBy('state')->get();

        return view('contractors.index', compact('contractors', 'sort', 'dir', 'total', 'states'));
    }

    public function create()
    {
        return view('contractors.create', [
            'contractor' => new Contractor(),
            'states' => State::orderBy('state')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['added_by'] = Auth::id();
        $contractor = Contractor::createNumbered($data);

        flash('Success!', 'Contractor ' . $contractor->number . ' created.');
        return redirect($contractor->path());
    }

    public function show(Contractor $contractor)
    {
        $contacts = $contractor->contacts()->with('state')->get();
        $jobs = $contractor->jobs()->with(['site.customer', 'categories'])->orderBy('id', 'desc')->get();

        return view('contractors.show', compact('contractor', 'contacts', 'jobs'));
    }

    public function edit(Contractor $contractor)
    {
        return view('contractors.edit', [
            'contractor' => $contractor,
            'states' => State::orderBy('state')->get(),
        ]);
    }

    public function update(Request $request, Contractor $contractor)
    {
        $data = $this->validated($request);
        $data['updated_by'] = Auth::id();
        $contractor->update($data);

        flash('Success!', 'Contractor updated.');
        return redirect($contractor->path());
    }

    public function destroy(Contractor $contractor)
    {
        if ($contractor->jobs()->exists()) {
            flash('Not deleted', 'This contractor has jobs. Move or delete those jobs first.', 'warning');
            return redirect($contractor->path());
        }

        // Its contacts stay; they are only unlinked from this contractor.
        $contractor->contacts()->detach();
        $contractor->delete();

        flash('Success!', 'Contractor ' . $contractor->name . ' deleted.', 'danger');
        return redirect('/contractors');
    }

    protected function validated(Request $request)
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address1' => ['nullable', 'string', 'max:255'],
            'address2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'zip' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30', new \App\Rules\PhoneNumber(optional($request->route('contractor'))->phone)],
            'email' => ['nullable', 'email', 'max:255'],
            'web' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }
}
