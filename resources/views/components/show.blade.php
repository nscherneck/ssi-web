@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Component')

@section('content')
@php $maker = $component->manufacturer; @endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => ($maker ? $maker->name . ' ' : '') . $component->model,
    'subtitle' => $component->componentCategory->name,
    'icon' => 'component',
    'crumbs' => ['Manufacturers' => '/manufacturers']
      + ($maker ? [$maker->name => $maker->path()] : [])
      + [$component->model => null],
  ])
    @include('partials.tw.pin-button', ['item' => $component, 'type' => 'component'])
    @include('partials.tw.edit-delete-buttons', [
      'editPermission' => 'Edit Component', 'editTarget' => 'updateComponentModal',
      'deletePermission' => 'Delete Component', 'deleteTarget' => 'deleteComponentModal',
    ])
  @endcomponent

  @if ($component->discontinued === 1)
    <div role="alert" class="alert alert-error alert-soft">
      @include('partials.icon', ['name' => 'warning'])
      <span class="font-semibold">This part is obsolete / discontinued.</span>
    </div>
  @endif

  {{-- Settings-style panel like the System page: a menu on the left and the open section on the
       right. Old #photos / #documents / #installed-photos links still open those sections. --}}
  @php
    $componentTabs = [
      'details' => ['Details', 'tag', null, 'Manufacturer, model, category and description.'],
      'notes' => ['Notes', 'notes', null, 'Anything worth knowing about this part.'],
      'installed' => ["Where It's Installed", 'system', $installedTotal, 'Every system this part is attached to.'],
      'photos' => ['Photos', 'camera', $photos->count(), 'Photos of the part itself.'],
      'installed-photos' => ['Photos Where Installed', 'camera', $installedPhotos->total(), 'System photos from every system this part is in, newest first.'],
    ];
    if (auth()->user()->can('View Component Document')) {
      $componentTabs['documents'] = ['Documents', 'folder', $documents->count(), 'Data sheets, manuals and other files.'];
    }
    $openTab = isset($componentTabs[request('tab')]) ? request('tab') : 'details';
    $selected = function ($key, $id) { return (string) request($key) === (string) $id ? 'selected' : ''; };
    // [sort key, label, first-click direction, th class]
    $installedColumns = [
      ['customer', 'Customer', 'asc', ''],
      ['site', 'Site', 'asc', ''],
      ['system', 'System', 'asc', ''],
      ['name', 'Label', 'asc', 'hidden sm:table-cell'],
      ['quantity', 'Qty', 'desc', 'text-right'],
    ];
    $sort = $installedSort;
    $dir = $installedDir;
  @endphp
  <section class="grid min-w-0 grid-cols-1 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs md:grid-cols-[15rem_minmax(0,1fr)]">
    @include('partials.tw.sections.nav', ['sectionTabs' => $componentTabs, 'sectionsPath' => $component->path()])

    <div class="min-w-0 p-4 sm:p-6">
      <div id="panel-details" role="tabpanel" aria-labelledby="tab-details" @if ($openTab !== 'details') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $componentTabs['details']])
          @can('Edit Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateComponentModal">
              @include('partials.icon', ['name' => 'edit']) Edit
            </button>
          @endcan
        @endcomponent
        @php
          $detailRows = [
            ['Manufacturer', $maker ? '<a href="' . e($maker->path()) . '" class="ssi-link">' . e($maker->name) . '</a>' : ''],
            ['Model', e($component->model)],
            ['Category', e($component->componentCategory->name)],
            ['Status', $component->discontinued === 1
              ? '<span class="badge badge-soft badge-error badge-sm">Discontinued</span>'
              : '<span class="badge badge-soft badge-success badge-sm">Current</span>'],
            ['Description', trim((string) $component->description) !== '' ? nl2br(e($component->description)) : '<span class="text-base-content/50">None</span>'],
          ];
        @endphp
        <dl class="divide-y divide-base-300">
          @foreach ($detailRows as $row)
            <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
              <dt class="text-sm font-medium">{{ $row[0] }}</dt>
              <dd class="text-sm leading-relaxed text-base-content/70">{!! $row[1] !!}</dd>
            </div>
          @endforeach
          <div class="py-3">@include('partials.tw.meta', ['model' => $component])</div>
        </dl>
      </div>

      <div id="panel-notes" role="tabpanel" aria-labelledby="tab-notes" @if ($openTab !== 'notes') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $componentTabs['notes']])
          @can('Edit Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#updateComponentModal">
              @include('partials.icon', ['name' => 'edit']) Edit
            </button>
          @endcan
        @endcomponent
        @if ($component->notes)
          <div class="text-sm leading-relaxed">{!! nl2br(e($component->notes)) !!}</div>
        @else
          <p class="text-sm text-base-content/60">No notes yet.</p>
        @endif
      </div>

      <div id="panel-installed" role="tabpanel" aria-labelledby="tab-installed" @if ($openTab !== 'installed') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $componentTabs['installed']])
        @if ($installedTotal)
          {{-- GET filters; public/js/live-filter.js reloads the table in place and keeps them in the URL. --}}
          <form id="installed-filters" action="{{ $component->path() }}" method="GET" data-live-filter
                class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 lg:items-end">
            <label class="flex flex-col gap-1">
              <span class="text-sm font-medium">Search</span>
              <input type="search" name="q" value="{{ request('q') }}" placeholder="Customer, site, system or label" class="input input-sm w-full" autocomplete="off">
            </label>
            @if ($installedCustomers->count() > 1)
              <label class="flex flex-col gap-1">
                <span class="text-sm font-medium">Customer</span>
                <select name="customer" class="select select-sm w-full">
                  <option value="">Any customer</option>
                  @foreach ($installedCustomers as $installedCustomer)
                    <option value="{{ $installedCustomer->id }}" {{ $selected('customer', $installedCustomer->id) }}>{{ $installedCustomer->name }}</option>
                  @endforeach
                </select>
              </label>
            @endif
            <div class="flex gap-2">
              <input type="hidden" name="tab" value="installed">
              <input type="hidden" name="sort" value="{{ $sort }}" data-default="customer">
              <input type="hidden" name="dir" value="{{ $dir }}" data-default="asc">
              <noscript><button type="submit" class="btn btn-sm btn-primary">Filter</button></noscript>
              <a href="{{ $component->path() }}?tab=installed" class="btn btn-sm btn-ghost" data-live-clear>Clear Filters</a>
            </div>
          </form>

          <div id="installed-results" data-live-region>
            @if ($installed->count())
              <div class="table-wrap overflow-hidden rounded-box border border-base-300">
                <table class="table table-sm">
                  <thead>
                    <tr>
                      @foreach ($installedColumns as $col)
                        @include('partials.tw.sort-th', ['sortKey' => $col[0], 'sortLabel' => $col[1], 'sortFirst' => $col[2], 'sortClass' => $col[3], 'sortExtra' => ['tab' => 'installed']])
                      @endforeach
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($installed as $row)
                      <tr class="hover:bg-base-200/60">
                        <td><a href="/customers/{{ $row->customer_id }}" class="ssi-link">{{ $row->customer_name }}</a></td>
                        <td><a href="/sites/{{ $row->site_id }}" class="ssi-link">{{ $row->site_name }}</a></td>
                        <td><a href="/systems/{{ $row->system_id }}?tab=components" class="ssi-link font-medium">{{ $row->system_name }}</a></td>
                        <td class="hidden text-base-content/70 sm:table-cell">{{ $row->name }}</td>
                        <td class="num pr-7 text-right">{{ $row->quantity }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <p class="text-sm text-base-content/60">No systems match these filters.</p>
            @endif
          </div>
        @else
          <p class="text-sm text-base-content/60">This part isn't attached to any system yet.</p>
        @endif
      </div>

      <div id="panel-photos" role="tabpanel" aria-labelledby="tab-photos" @if ($openTab !== 'photos') hidden @endif>
        @component('partials.tw.sections.heading', ['tab' => $componentTabs['photos']])
          @can('Edit Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addComponentPhotoModal">
              @include('partials.icon', ['name' => 'plus']) Add Photo
            </button>
          @endcan
        @endcomponent
        @if ($photos->count())
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
            @foreach ($photos as $photo)
              <a href="{{ $photo->pathToComponentPhoto() }}" class="group flex flex-col gap-1">
                <span class="block aspect-[4/3] overflow-hidden rounded-lg border border-base-300 bg-base-200">
                  <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->caption ?: $component->model }}" loading="lazy"
                       class="h-full w-full object-cover transition-transform group-hover:scale-[1.03]">
                </span>
                @if ($photo->caption)
                  <span class="line-clamp-2 text-xs">{{ $photo->caption }}</span>
                @endif
              </a>
            @endforeach
          </div>
        @else
          <p class="text-sm text-base-content/60">No photos yet.</p>
        @endif
      </div>

      <div id="panel-installed-photos" role="tabpanel" aria-labelledby="tab-installed-photos" @if ($openTab !== 'installed-photos') hidden @endif>
        @include('partials.tw.sections.heading', ['tab' => $componentTabs['installed-photos']])
        @include('components.partials.installed_photos')
      </div>

      @can('View Component Document')
        <div id="panel-documents" role="tabpanel" aria-labelledby="tab-documents" @if ($openTab !== 'documents') hidden @endif>
          @component('partials.tw.sections.heading', ['tab' => $componentTabs['documents']])
            @can('Create Component Document')
              <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addComponentDocumentModal">
                @include('partials.icon', ['name' => 'plus']) Add Document
              </button>
            @endcan
          @endcomponent
          @if ($documents->count())
            <ul class="overflow-hidden rounded-box border border-base-300">
              @foreach ($documents as $document)
                <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
                  <span class="text-base-content/50">@include('partials.icon', ['name' => 'file'])</span>
                  <a href="/components/document/{{ $document->id }}" target="_blank" class="ssi-link min-w-0 flex-1 truncate font-medium">{{ $document->file_name }}.{{ $document->ext }}</a>
                  @can('Delete Component Document')
                    <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#delete{{ $document->id }}ComponentDocumentModal" aria-label="Delete document">
                      @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
                    </button>
                  @endcan
                </li>
              @endforeach
            </ul>
          @else
            <p class="text-sm text-base-content/60">No documents yet.</p>
          @endif
        </div>
      @endcan
    </div>
  </section>
</main>

@can('Edit Component')
  @include('partials.tw.modals.edit_component')
  @include('partials.tw.modals.upload', [
    'id' => 'addComponentPhotoModal', 'title' => 'Add a Photo', 'action' => '/components/' . $component->id . '/photos',
    'fileName' => 'image', 'accept' => 'image/*', 'textName' => 'caption', 'textLabel' => 'Caption',
  ])
@endcan
@can('Delete Component')
  @component('ui.confirm-delete', ['id' => 'deleteComponentModal', 'action' => '/components/' . $component->id])
    Deleting this component removes it from every system it's attached to.
  @endcomponent
@endcan
@can('Create Component Document')
  @component('ui.modal', ['id' => 'addComponentDocumentModal', 'title' => 'Add Document'])
    <form action="/component/{{ $component->id }}/document" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
      {{ csrf_field() }}
      <input type="file" name="document" class="file-input w-full" required>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Upload</button>
      </div>
    </form>
  @endcomponent
@endcan
@can('Delete Component Document')
  @foreach ($documents as $document)
    @component('ui.confirm-delete', ['id' => 'delete' . $document->id . 'ComponentDocumentModal', 'action' => '/components/document/' . $document->id])
      This deletes {{ $document->file_name }}.{{ $document->ext }}.
    @endcomponent
  @endforeach
@endcan
@endsection

@push('scripts')
  <script src="{{ versioned_asset('js/live-filter.js') }}"></script>
  @include('partials.tw.sections.script', ['keepQueryFor' => 'installed'])
@endpush
