@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | System Record')

@section('content')
@php
  $detectionCategories = [1, 14, 2, 13, 3, 4, 15, 10, 6, 12];
  $componentCount = $system->components->sum('pivot.quantity');
@endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $system->name,
    'subtitle' => $system->systemType->type,
    'icon' => 'system',
    'crumbs' => [
      'Customers' => '/customers',
      $system->site->customer->name => $system->site->customer->path(),
      $system->site->name => $system->site->path(),
      $system->name => null,
    ],
  ])
    @include('partials.tw.pin-button', ['item' => $system, 'type' => 'system'])
    @include('partials.tw.edit-delete-buttons', [
      'editPermission' => 'Edit System', 'editTarget' => 'updateSystemModal',
      'deletePermission' => 'Delete System', 'deleteTarget' => 'deleteSystemModal',
    ])
  @endcomponent

  {{-- One full-width settings-style panel, like the Customer page: a menu on the left and the
       open section on the right. Old #photos / #documents / #tests links open those sections. --}}
  @php
    $systemTabs = [
      'info' => ['System Info', 'tag', null, 'Type, install details and the next test due.'],
      'notes' => ['Notes', 'notes', null, 'Anything worth knowing about this system.'],
      'components' => ['Components', 'component', $componentCount, 'Devices and parts installed in this system.'],
      'itm' => ['ITM', 'clipboard', $system->tests->count(), 'Inspection, testing and maintenance records.'],
      'documents' => ['Documents', 'folder', count($documents), 'Drawings, manuals and other files.'],
      'photos' => ['Photos', 'camera', $photos->count(), 'All photos of this system. The primary photo shows beside this panel.'],
    ];
    $openTab = isset($systemTabs[request('tab')]) ? request('tab') : 'info';
  @endphp
  {{-- With a primary photo: the photo on the left and the panel beside it. The photo's column is
       as wide as the photo shown at a fixed height, so a portrait photo leaves the panel more
       room than a landscape one. Side by side from laptop width (lg) up; on tablets and phones
       the photo sits above the panel.
       Without a photo the panel is full width. --}}
  @if ($primaryPhoto)
  <div class="grid grid-cols-1 items-start gap-7 lg:grid-cols-[auto_minmax(0,1fr)]">
    @include('systems.partials.primary_photo')
  @endif
  <section class="grid min-w-0 grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs {{ $primaryPhoto ? 'md:grid-cols-[13rem_minmax(0,1fr)]' : 'md:grid-cols-[15rem_minmax(0,1fr)]' }}">
    @include('partials.tw.sections.nav', ['sectionTabs' => $systemTabs, 'sectionsPath' => $system->path()])

    <div class="min-w-0 p-4 sm:p-6">
      {{-- System Info, with the primary photo on the right (below on phones) --}}
      <div id="panel-info" role="tabpanel" aria-labelledby="tab-info" @if ($openTab !== 'info') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $systemTabs['info']])
        <div>
          <div class="min-w-0">
            @if ($system->next_test_date)
              <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-box border border-warning/40 bg-warning/10 px-4 py-3">
                <div>
                  <div class="text-xs font-semibold uppercase tracking-wider text-warning">Next test due</div>
                  <div class="text-lg font-semibold">{{ $system->next_test_date->format('F Y') }}</div>
                </div>
                @can('Edit System')
                  <div class="flex gap-2">
                    <button type="button" class="btn btn-xs" data-toggle="modal" data-target="#updateNextTestDateModal">
                      @include('partials.icon', ['name' => 'edit', 'iconSize' => 13]) Change
                    </button>
                    <button type="button" class="btn btn-xs" data-toggle="modal" data-target="#nullifyNextTestDateModal">
                      @include('partials.icon', ['name' => 'trash', 'iconSize' => 13]) Clear
                    </button>
                  </div>
                @endcan
              </div>
            @endif
            @php
              $infoRows = [
                ['Type', e($system->systemType->type)],
                ['Installed', e($system->install_date->format('F j, Y'))],
                ['Status', $system->is_active
                  ? '<span class="badge badge-soft badge-success badge-sm">Active</span>'
                  : '<span class="badge badge-ghost badge-sm">Inactive</span>'],
                ['Installed by SSI', $system->ssi_install == 1 ? 'Yes' : 'No'],
                ['Tested by SSI', $system->ssi_test_acct == 1 ? 'Yes' : 'No'],
              ];
            @endphp
            <dl class="divide-y divide-base-300">
              @foreach ($infoRows as $row)
                <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
                  <dt class="text-sm font-medium">{{ $row[0] }}</dt>
                  <dd class="text-sm text-base-content/70">{!! $row[1] !!}</dd>
                </div>
              @endforeach
              <div class="py-3">@include('partials.tw.meta', ['model' => $system])</div>
            </dl>
          </div>
        </div>
      </div>

      {{-- Notes --}}
      <div id="panel-notes" role="tabpanel" aria-labelledby="tab-notes" @if ($openTab !== 'notes') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $systemTabs['notes']])
          @can('Edit System')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateSystemModal">
              @include('partials.icon', ['name' => 'edit']) Edit Notes
            </button>
          @endcan
        @endcomponent
        @if ($system->notes)
          <div class="text-sm leading-relaxed">{!! nl2br(e($system->notes)) !!}</div>
        @else
          <p class="text-sm text-base-content/60">No notes yet.</p>
        @endif
      </div>

      {{-- Components --}}
      <div id="panel-components" role="tabpanel" aria-labelledby="tab-components" @if ($openTab !== 'components') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $systemTabs['components']])
          @can('Attach Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#attachComponentModal">
              @include('partials.icon', ['name' => 'plus']) Attach Component
            </button>
          @endcan
        @endcomponent
        <div class="overflow-hidden rounded-box border border-base-300">
          <div class="px-4 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/60">Detection &amp; controls</div>
          @include('systems.partials.components_table', ['categoryIds' => $detectionCategories])
          @if ($system->getComponent(5)->count() > 0)
            <div class="border-t border-base-300 px-4 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/60">Renewable components</div>
            @include('systems.partials.components_table', ['categoryIds' => [5]])
          @endif
          @if ($system->getComponent(7)->count() > 0)
            <div class="border-t border-base-300 px-4 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/60">Agent tanks</div>
            @include('systems.partials.components_table', ['categoryIds' => [7]])
          @endif
        </div>
      </div>

      {{-- ITM (inspection, testing and maintenance) --}}
      <div id="panel-itm" role="tabpanel" aria-labelledby="tab-itm" @if ($openTab !== 'itm') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $systemTabs['itm']])
          @can('Create Test')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addTestModal">
              @include('partials.icon', ['name' => 'plus']) Add Test
            </button>
          @endcan
        @endcomponent
        <div class="table-wrap overflow-hidden rounded-box border border-base-300">
          <table class="table table-sm">
            <thead>
              <tr><th>Date</th><th>Type</th><th>Result</th><th class="hidden sm:table-cell">Technician</th><th class="hidden md:table-cell">Added by</th></tr>
            </thead>
            <tbody>
              @forelse ($system->tests as $test)
                <tr class="hover:bg-base-200/60">
                  <td class="whitespace-nowrap"><a href="{{ $test->path() }}" class="ssi-link font-medium">{{ $test->test_date->format('M j, Y') }}</a></td>
                  <td>{{ $test->testType->name }}</td>
                  <td>{{ $test->testResult->name }}</td>
                  <td class="hidden sm:table-cell">{{ $test->technician->first_name }} {{ $test->technician->last_name }}</td>
                  <td class="hidden md:table-cell">{{ $test->addedBy->first_name }} {{ $test->addedBy->last_name }}</td>
                </tr>
              @empty
                <tr><td colspan="5" class="text-base-content/60">No tests yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      {{-- Documents --}}
      <div id="panel-documents" role="tabpanel" aria-labelledby="tab-documents" @if ($openTab !== 'documents') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $systemTabs['documents']])
          @can('Create System Document')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSystemDocumentModal">
              @include('partials.icon', ['name' => 'plus']) Add Document
            </button>
          @endcan
        @endcomponent
        @if (count($documents))
          <ul class="overflow-hidden rounded-box border border-base-300">
            @foreach ($documents as $document)
              <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
                <span class="text-base-content/50">@include('partials.icon', ['name' => 'file'])</span>
                <div class="min-w-0 flex-1">
                  <a href="/systems/document/{{ $document->id }}" target="_blank" class="ssi-link block truncate font-medium">{{ $document->fullDocumentName }}</a>
                  @if ($document->description)
                    <div class="text-xs text-base-content/60">{{ $document->description }}</div>
                  @endif
                </div>
                <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#update{{ $document->id }}SystemDocumentModal" aria-label="Edit description">
                  @include('partials.icon', ['name' => 'edit', 'iconSize' => 14])
                </button>
                <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#delete{{ $document->id }}SystemDocumentModal" aria-label="Delete document">
                  @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
                </button>
              </li>
            @endforeach
          </ul>
        @else
          <p class="text-sm text-base-content/60">No documents yet.</p>
        @endif
      </div>

      {{-- Photos --}}
      <div id="panel-photos" role="tabpanel" aria-labelledby="tab-photos" @if ($openTab !== 'photos') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $systemTabs['photos']])
          @can('Create System Photo')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSystemPhotoModal">
              @include('partials.icon', ['name' => 'plus']) Add Photo
            </button>
          @endcan
        @endcomponent
        @include('systems.partials.photo_grid')
      </div>
    </div>
  </section>
  @if ($primaryPhoto)
  </div>
  @endif
</main>

@if ($system->next_test_date)
  @can('Edit System')
    @component('ui.modal', ['id' => 'updateNextTestDateModal', 'title' => 'Next test date'])
      <form action="/system/{{ $system->id }}/update_next_test_date" method="POST" class="flex flex-col gap-3">
        {{ csrf_field() }}
        {{ method_field('PUT') }}
        @include('partials.tw.field', ['label' => 'Next Test Date', 'name' => 'next_test_date', 'type' => 'date', 'value' => $system->next_test_date->format('Y-m-d')])
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    @endcomponent
    <dialog id="nullifyNextTestDateModal" class="modal modal-bottom sm:modal-middle">
      <div class="modal-box text-center" style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px));">
        <h3 class="text-lg font-semibold">Clear the next test date?</h3>
        <p class="mt-2 text-sm text-base-content/70">This system will no longer show a next test due date.</p>
        <form action="/system/{{ $system->id }}/nullify_next_test_date" method="POST" class="mt-5 flex justify-center gap-2">
          {{ csrf_field() }}
          {{ method_field('PUT') }}
          <button type="button" class="btn" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-error">Clear</button>
        </form>
      </div>
      <form method="dialog" class="modal-backdrop"><button>close</button></form>
    </dialog>
  @endcan
@endif

@can('Edit System')
  @include('partials.tw.modals.edit_system')
@endcan
@foreach ($documents as $document)
  @include('partials.tw.modals.edit_text', [
    'id' => 'update' . $document->id . 'SystemDocumentModal', 'title' => 'Edit Document',
    'action' => '/systems/document/' . $document->id, 'name' => 'description', 'label' => 'Description',
    'value' => $document->description,
  ])
  @component('ui.confirm-delete', ['id' => 'delete' . $document->id . 'SystemDocumentModal', 'action' => '/systems/document/' . $document->id])
    This deletes {{ $document->fullDocumentName }}.
  @endcomponent
@endforeach
@can('Delete System')
  @component('ui.confirm-delete', ['id' => 'deleteSystemModal', 'action' => '/systems/' . $system->id])
    You can't delete a system that still has tests.
  @endcomponent
@endcan
@can('Attach Component')
  @include('partials.tw.modals.attach_component')
@endcan
@can('Create Test')
  @include('partials.tw.modals.add_test')
@endcan
@can('Create System Photo')
  @include('partials.tw.modals.upload', [
    'id' => 'addSystemPhotoModal', 'title' => 'Add a Photo', 'action' => '/systems/' . $system->id . '/photos',
    'fileName' => 'image', 'accept' => 'image/*', 'textName' => 'caption', 'textLabel' => 'Caption',
  ])
@endcan
@can('Create System Document')
  @include('partials.tw.modals.upload', [
    'id' => 'addSystemDocumentModal', 'title' => 'Add a Document', 'action' => '/systems/' . $system->id . '/document',
    'fileName' => 'document', 'accept' => '', 'textName' => 'description', 'textLabel' => 'Description',
  ])
@endcan
@endsection

@push('scripts')
  @include('partials.tw.sections.script', ['hashAliases' => ['tests' => 'itm']])
@endpush
