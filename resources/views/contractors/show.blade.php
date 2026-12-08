@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | ' . $contractor->name)

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $contractor->name,
    'subtitle' => 'Contractor ' . $contractor->number . ($contractor->location() ? ' · ' . $contractor->location() : ''),
    'icon' => 'contractor',
    'crumbs' => ['Contractors' => '/contractors', $contractor->name => null],
  ])
    @include('partials.tw.directions-link', ['address' => $contractor->directionsAddress(), 'linkClass' => 'btn btn-sm btn-primary'])
    @can('Edit Contractor')
      <a href="{{ $contractor->path() }}/edit" class="btn btn-sm">@include('partials.icon', ['name' => 'edit']) Edit</a>
    @endcan
    @can('Delete Contractor')
      <button type="button" class="btn btn-sm text-error" data-toggle="modal" data-target="#deleteContractorModal">
        @include('partials.icon', ['name' => 'trash']) Delete
      </button>
    @endcan
  @endcomponent

  @php
    $ctTabs = ['details' => ['Details', 'tag', null, 'Address, phone, email and website.']];
    if (auth()->user()->can('View Contact')) {
      $ctTabs['contacts'] = ['Contacts', 'contact', $contacts->count(), 'People at this contractor.'];
    }
    if (auth()->user()->can('View Job')) {
      $ctTabs['jobs'] = ['Jobs', 'job', $jobs->count(), 'Jobs this contractor is doing or has done.'];
    }
    $openTab = isset($ctTabs[request('tab')]) ? request('tab') : 'details';
  @endphp
  <section class="grid min-w-0 grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    @include('partials.tw.sections.nav', ['sectionTabs' => $ctTabs, 'sectionsPath' => $contractor->path()])

    <div class="min-w-0 p-4 sm:p-6">
      <div id="panel-details" role="tabpanel" aria-labelledby="tab-details" @if ($openTab !== 'details') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $ctTabs['details']])
        @include('partials.tw.contact-details', ['detailRows' => [
          ['ID', '<span class="num font-semibold text-base-content">' . e($contractor->number) . '</span>'],
          ['Address', e(trim(implode("\n", array_filter([$contractor->address1, $contractor->address2,
              trim($contractor->city . ($contractor->city && $contractor->state ? ', ' : '') . ($contractor->state ? $contractor->state->state : '') . ' ' . $contractor->zip)]))))],
          ['Phone', $contractor->phone ? '<a href="tel:' . e($contractor->phone) . '" class="ssi-link">' . e($contractor->phone) . '</a>' : ''],
          ['Email', $contractor->email ? '<a href="mailto:' . e($contractor->email) . '" class="ssi-link">' . e($contractor->email) . '</a>' : ''],
          ['Web', $contractor->web ? '<a href="' . e(\Illuminate\Support\Str::startsWith($contractor->web, ['http://', 'https://']) ? $contractor->web : 'https://' . $contractor->web) . '" target="_blank" rel="noopener" class="ssi-link">' . e($contractor->web) . '</a>' : ''],
          ['Notes', trim((string) $contractor->notes) !== '' ? view('partials.tw.markdown', ['text' => $contractor->notes])->render() : ''],
        ], 'detailModel' => $contractor])
      </div>

      @if (isset($ctTabs['contacts']))
        <div id="panel-contacts" role="tabpanel" aria-labelledby="tab-contacts" @if ($openTab !== 'contacts') hidden @endif>
          @include('partials.tw.sections.heading', ['tab' => $ctTabs['contacts']])
          @include('contacts.partials.linked', ['contacts' => $contacts, 'linkTarget' => $contractor, 'plain' => true])
        </div>
      @endif

      @if (isset($ctTabs['jobs']))
        <div id="panel-jobs" role="tabpanel" aria-labelledby="tab-jobs" @if ($openTab !== 'jobs') hidden @endif>
          @component('partials.tw.sections.heading', ['tab' => $ctTabs['jobs']])
            @can('Create Job')
              <a href="/jobs/create?contractor={{ $contractor->id }}" class="btn btn-sm btn-primary">@include('partials.icon', ['name' => 'plus']) New Job</a>
            @endcan
          @endcomponent
          @include('jobs.partials.table', ['jobs' => $jobs, 'plain' => true, 'showCustomer' => true, 'showContractor' => false])
        </div>
      @endif
    </div>
  </section>
</main>

@can('Delete Contractor')
  @component('ui.confirm-delete', ['id' => 'deleteContractorModal', 'action' => $contractor->path()])
    This deletes {{ $contractor->name }}. Its contacts are kept. A contractor with jobs can't be deleted.
  @endcomponent
@endcan
@endsection

@push('scripts')
  @include('partials.tw.sections.script')
@endpush
