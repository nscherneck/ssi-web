@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | ' . $contact->full_name)

@section('content')
@php
  $csLink = function ($value, $scheme) {
      return $value ? '<a href="' . $scheme . e($value) . '" class="ssi-link">' . e($value) . '</a>' : '';
  };
  $csWeb = $contact->web
      ? '<a href="' . e(\Illuminate\Support\Str::startsWith($contact->web, ['http://', 'https://']) ? $contact->web : 'https://' . $contact->web) . '" target="_blank" rel="noopener" class="ssi-link">' . e($contact->web) . '</a>'
      : '';
  $csLinkCount = collect($links)->sum(function ($items) { return $items->count(); });
  $csTabs = [
    'details' => ['Details', 'tag', null, 'Phone numbers, email and address.'],
    'links' => ['Belongs To', 'customer', $csLinkCount, 'Contractors, customers, sites and work orders this person is a contact for.'],
  ];
  $openTab = isset($csTabs[request('tab')]) ? request('tab') : 'details';
  $csGroups = ['contractor' => 'Contractors', 'customer' => 'Customers', 'site' => 'Sites', 'workorder' => 'Work Orders'];
  $csIcons = ['contractor' => 'contractor', 'customer' => 'customer', 'site' => 'site', 'workorder' => 'clipboard'];
@endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $contact->full_name,
    'subtitle' => 'Contact ' . $contact->number . ($contact->location() ? ' · ' . $contact->location() : ''),
    'icon' => 'contact',
    'crumbs' => ['Contacts' => '/contacts', $contact->full_name => null],
  ])
    @can('Edit Contact')
      <a href="{{ $contact->path() }}/edit" class="btn btn-sm">@include('partials.icon', ['name' => 'edit']) Edit</a>
    @endcan
    @can('Delete Contact')
      <button type="button" class="btn btn-sm text-error" data-toggle="modal" data-target="#deleteContactModal">
        @include('partials.icon', ['name' => 'trash']) Delete
      </button>
    @endcan
  @endcomponent

  <section class="grid min-w-0 grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    @include('partials.tw.sections.nav', ['sectionTabs' => $csTabs, 'sectionsPath' => $contact->path()])

    <div class="min-w-0 p-4 sm:p-6">
      <div id="panel-details" role="tabpanel" aria-labelledby="tab-details" @if ($openTab !== 'details') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $csTabs['details']])
        @include('partials.tw.contact-details', ['detailRows' => [
          ['ID', '<span class="num font-semibold text-base-content">' . e($contact->number) . '</span>'],
          ['Title', e($contact->title)],
          ['Mobile Phone', $csLink($contact->mobile_phone, 'tel:')],
          ['Office Phone', $csLink($contact->office_phone, 'tel:')],
          ['Fax', e($contact->fax)],
          ['Email 1', $csLink($contact->email1, 'mailto:')],
          ['Email 2', $csLink($contact->email2, 'mailto:')],
          ['Address', e(trim(implode("\n", array_filter([$contact->address1, $contact->address2,
              trim($contact->city . ($contact->city && $contact->state ? ', ' : '') . ($contact->state ? $contact->state->state : '') . ' ' . $contact->zip)]))))],
          ['Web', $csWeb],
          ['Notes', trim((string) $contact->notes) !== '' ? view('partials.tw.markdown', ['text' => $contact->notes])->render() : ''],
        ], 'detailModel' => $contact])
      </div>

      <div id="panel-links" role="tabpanel" aria-labelledby="tab-links" @if ($openTab !== 'links') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $csTabs['links']])
        @if ($csLinkCount)
          <div class="flex flex-col gap-5">
            @foreach ($csGroups as $csType => $csGroupLabel)
              @if ($links[$csType]->count())
                <div>
                  <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-base-content/60">{{ $csGroupLabel }}</h3>
                  <ul class="overflow-hidden rounded-box border border-base-300">
                    @foreach ($links[$csType] as $csTarget)
                      <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
                        <span class="text-base-content/50">@include('partials.icon', ['name' => $csIcons[$csType]])</span>
                        <div class="min-w-0 flex-1">
                          <a href="{{ $csTarget->path() }}" class="ssi-link font-medium">{{ \App\Contact::linkLabel($csTarget) }}</a>
                          @if ($csType === 'site' && $csTarget->customer)
                            <div class="text-xs text-base-content/60">{{ $csTarget->customer->name }}</div>
                          @elseif ($csType === 'workorder' && $csTarget->site)
                            <div class="text-xs text-base-content/60">{{ optional($csTarget->customer)->name }} · {{ $csTarget->site->name }}</div>
                          @endif
                        </div>
                        @can('Edit Contact')
                          <form method="POST" action="{{ $contact->path() }}/links/{{ $csType }}/{{ $csTarget->id }}">
                            {{ csrf_field() }}
                            {{ method_field('DELETE') }}
                            <input type="hidden" name="back" value="contact">
                            <button type="submit" class="btn btn-ghost btn-xs text-error">@include('partials.icon', ['name' => 'remove', 'iconSize' => 12]) Remove</button>
                          </form>
                        @endcan
                      </li>
                    @endforeach
                  </ul>
                </div>
              @endif
            @endforeach
          </div>
        @else
          <p class="text-sm text-base-content/60">Not added to anything yet. Add a contact from the Contacts section of a contractor, customer, site or work order.</p>
        @endif
      </div>
    </div>
  </section>
</main>

@can('Delete Contact')
  @component('ui.confirm-delete', ['id' => 'deleteContactModal', 'action' => $contact->path()])
    This deletes {{ $contact->full_name }} and takes them off every contractor, customer, site and work order.
  @endcomponent
@endcan
@endsection

@push('scripts')
  @include('partials.tw.sections.script')
@endpush
