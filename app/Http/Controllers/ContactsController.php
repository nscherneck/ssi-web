<?php

namespace App\Http\Controllers;

use App\Contact;
use App\State;
use App\Support\TableSort;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContactsController extends Controller
{
    /**
     * Contacts table: search (q), what they belong to (link), and sortable columns.
     */
    public function index(Request $request)
    {
        $sortIn = TableSort::remember('contacts', $request->only(['sort', 'dir']), array_keys(Contact::SORTS));
        $sort = array_key_exists($sortIn['sort'] ?? null, Contact::SORTS) ? $sortIn['sort'] : 'name';
        $dir = in_array($sortIn['dir'] ?? null, ['asc', 'desc'], true) ? ($sortIn['dir'] ?? null) : 'asc';

        $contacts = Contact::query()->with('state')
            ->withCount(['contractors', 'customers', 'sites', 'workOrders'])
            ->filter($request->only(['q', 'link']))
            ->orderByRaw(Contact::SORTS[$sort] . ' ' . $dir)
            ->orderBy('contacts.first_name')
            ->paginate(50)->withQueryString();
        $total = Contact::count();

        return view('contacts.index', compact('contacts', 'sort', 'dir', 'total'));
    }

    /**
     * New contact form. ?link=customer&id=5 links the new contact to that record when saved.
     */
    public function create(Request $request)
    {
        $linkTo = Contact::linkTarget($request->query('link'), $request->query('id'));

        return view('contacts.create', [
            'contact' => new Contact(),
            'states' => State::orderBy('state')->get(),
            'linkTo' => $linkTo,
            'linkType' => $linkTo ? Contact::linkType($linkTo) : null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['added_by'] = Auth::id();
        $linkTo = Contact::linkTarget($request->input('link'), $request->input('link_id'));

        $contact = Contact::createNumbered($data);
        if ($linkTo) {
            $linkTo->contacts()->syncWithoutDetaching([$contact->id]);
            flash('Success!', $contact->full_name . ' added to ' . Contact::linkLabel($linkTo) . '.');
            return redirect($this->contactsTabPath($linkTo));
        }

        flash('Success!', 'Contact ' . $contact->number . ' created.');
        return redirect($contact->path());
    }

    public function show(Contact $contact)
    {
        $links = [];
        foreach (Contact::LINK_TYPES as $type => $info) {
            $links[$type] = $contact->{$info[2]}()->get();
        }

        return view('contacts.show', compact('contact', 'links'));
    }

    public function edit(Contact $contact)
    {
        return view('contacts.edit', [
            'contact' => $contact,
            'states' => State::orderBy('state')->get(),
        ]);
    }

    public function update(Request $request, Contact $contact)
    {
        $data = $this->validated($request);
        $data['updated_by'] = Auth::id();
        $contact->update($data);

        flash('Success!', 'Contact updated.');
        return redirect($contact->path());
    }

    public function destroy(Contact $contact)
    {
        DB::table('contactables')->where('contact_id', $contact->id)->delete();
        $contact->delete();

        flash('Success!', 'Contact ' . $contact->full_name . ' deleted.', 'danger');
        return redirect('/contacts');
    }

    /**
     * Link an existing contact to a contractor, customer, site or work order.
     */
    public function link(Request $request)
    {
        $request->validate([
            'contact_id' => ['required', 'integer', 'exists:contacts,id'],
            'link' => ['required', Rule::in(array_keys(Contact::LINK_TYPES))],
            'link_id' => ['required', 'integer'],
        ]);
        $target = Contact::linkTarget($request->input('link'), $request->input('link_id'));
        abort_unless($target, 404);

        $contact = Contact::findOrFail($request->input('contact_id'));
        $target->contacts()->syncWithoutDetaching([$contact->id]);

        flash('Success!', $contact->full_name . ' added to ' . Contact::linkLabel($target) . '.');
        return redirect($this->contactsTabPath($target));
    }

    /**
     * Unlink a contact from one record. The contact itself stays.
     */
    public function unlink(Request $request, Contact $contact, $type, $id)
    {
        $target = Contact::linkTarget($type, $id);
        abort_unless($target, 404);
        $target->contacts()->detach($contact->id);

        flash('Success!', $contact->full_name . ' removed from ' . Contact::linkLabel($target) . '.');
        return redirect($request->input('back') === 'contact' ? $contact->path() : $this->contactsTabPath($target));
    }

    /**
     * Where the contacts of a record are listed.
     */
    protected function contactsTabPath($target)
    {
        return Contact::linkType($target) === 'site' ? $target->path() . '#contacts' : $target->path() . '?tab=contacts';
    }

    protected function validated(Request $request)
    {
        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:100'],
            'address1' => ['nullable', 'string', 'max:255'],
            'address2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state_id' => ['nullable', 'integer', 'exists:states,id'],
            'zip' => ['nullable', 'string', 'max:20'],
            'mobile_phone' => ['nullable', 'string', 'max:30', new \App\Rules\PhoneNumber(optional($request->route('contact'))->mobile_phone)],
            'office_phone' => ['nullable', 'string', 'max:30', new \App\Rules\PhoneNumber(optional($request->route('contact'))->office_phone)],
            'fax' => ['nullable', 'string', 'max:30', new \App\Rules\PhoneNumber(optional($request->route('contact'))->fax)],
            'email1' => ['nullable', 'email', 'max:255'],
            'email2' => ['nullable', 'email', 'max:255'],
            'web' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
        ]);
    }
}
