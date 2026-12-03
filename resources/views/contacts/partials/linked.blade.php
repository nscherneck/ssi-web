{{-- Contacts of one record (contractor, customer, site or work order), with Add Contact (link an
     existing contact), New Contact (create one already linked) and Remove (unlink).
     Needs $contacts and $linkTarget (the record). Optional $plain (no outer border). --}}
@php
  $lnType = \App\Contact::linkType($linkTarget);
  $lnModal = 'addContactModal-' . $lnType . '-' . $linkTarget->id;
@endphp
@can('Edit Contact')
  <div class="mb-3 flex flex-wrap justify-end gap-2" data-contact-actions>
    <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#{{ $lnModal }}">
      @include('partials.icon', ['name' => 'plus']) Add Contact
    </button>
    @can('Create Contact')
      <a href="/contacts/create?link={{ $lnType }}&amp;id={{ $linkTarget->id }}" class="btn btn-sm btn-primary">
        @include('partials.icon', ['name' => 'contact']) New Contact
      </a>
    @endcan
  </div>
@endcan
<div class="table-wrap @if (empty($plain)) overflow-hidden rounded-box border border-base-300 @endif">
  <table class="table table-sm">
    <thead>
      <tr><th>Name</th><th class="hidden sm:table-cell">Phone</th><th class="hidden md:table-cell">Email</th><th></th></tr>
    </thead>
    <tbody>
      @forelse ($contacts as $lnContact)
        <tr class="hover:bg-base-200/60">
          <td class="min-w-40">
            <a href="{{ $lnContact->path() }}" class="ssi-link font-medium">{{ $lnContact->full_name }}</a>
            @if ($lnContact->title)<div class="text-xs text-base-content/60">{{ $lnContact->title }}</div>@endif
            <div class="text-xs text-base-content/60 sm:hidden">{{ $lnContact->mobile_phone ?: $lnContact->office_phone }}</div>
          </td>
          <td class="hidden whitespace-nowrap text-sm sm:table-cell">
            @if ($lnContact->mobile_phone)<div><a href="tel:{{ $lnContact->mobile_phone }}" class="ssi-link">{{ $lnContact->mobile_phone }}</a> <span class="text-xs text-base-content/50">mobile</span></div>@endif
            @if ($lnContact->office_phone)<div><a href="tel:{{ $lnContact->office_phone }}" class="ssi-link">{{ $lnContact->office_phone }}</a> <span class="text-xs text-base-content/50">office</span></div>@endif
          </td>
          <td class="hidden text-sm md:table-cell">
            @if ($lnContact->email1)<a href="mailto:{{ $lnContact->email1 }}" class="ssi-link">{{ $lnContact->email1 }}</a>@endif
          </td>
          <td class="text-right">
            @can('Edit Contact')
              <form method="POST" action="{{ $lnContact->path() }}/links/{{ $lnType }}/{{ $linkTarget->id }}" class="inline">
                {{ csrf_field() }}
                {{ method_field('DELETE') }}
                <button type="submit" class="btn btn-ghost btn-xs text-error" title="Remove {{ $lnContact->full_name }} from here (the contact is kept)">
                  @include('partials.icon', ['name' => 'remove', 'iconSize' => 12]) Remove
                </button>
              </form>
            @endcan
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="text-base-content/60">No contacts yet.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>

@can('Edit Contact')
  @php
    $lnLinkedIds = $contacts->pluck('id')->all();
    $lnChoices = \App\Contact::orderBy('last_name')->orderBy('first_name')->get(['id', 'number', 'first_name', 'last_name', 'city'])
      ->reject(function ($c) use ($lnLinkedIds) { return in_array($c->id, $lnLinkedIds); });
  @endphp
  @push('modals')
  <dialog id="{{ $lnModal }}" class="modal modal-bottom sm:modal-middle">
    <div class="modal-box" style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px));">
      <h3 class="text-lg font-semibold">Add a Contact</h3>
      <p class="mt-1 text-sm text-base-content/60">Pick someone who is already in Contacts, or make a new contact.</p>
      <form method="POST" action="/contactlinks" class="mt-4 flex flex-col gap-4">
        {{ csrf_field() }}
        <input type="hidden" name="link" value="{{ $lnType }}">
        <input type="hidden" name="link_id" value="{{ $linkTarget->id }}">
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Contact</span>
          <select name="contact_id" class="select w-full" required>
            <option value="">Choose a contact</option>
            @foreach ($lnChoices as $lnChoice)
              <option value="{{ $lnChoice->id }}">{{ $lnChoice->sort_name }}{{ $lnChoice->city ? ' (' . $lnChoice->city . ')' : '' }} · {{ $lnChoice->number }}</option>
            @endforeach
          </select>
        </label>
        <div class="flex flex-wrap justify-end gap-2">
          @can('Create Contact')
            <a href="/contacts/create?link={{ $lnType }}&amp;id={{ $linkTarget->id }}" class="btn btn-ghost mr-auto">New Contact</a>
          @endcan
          <button type="button" class="btn" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Add Contact</button>
        </div>
      </form>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
  </dialog>
  @endpush
@endcan
