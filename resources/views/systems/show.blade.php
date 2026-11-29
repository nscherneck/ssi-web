@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | System Record')

@section('content')
@php
  $detectionCategories = [1, 14, 2, 13, 3, 4, 15, 10, 6, 12];
  $componentCount = $system->components->sum('pivot.quantity');
@endphp
<main class="page">
  @include('partials.tw.flash')

  @component('components.tw.page-header', [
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

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,3fr)]">
    <div class="flex min-w-0 flex-col gap-6">
      @if ($system->next_test_date)
        <section class="rounded-box border border-warning/40 bg-warning/10 p-4">
          <div class="text-xs font-semibold uppercase tracking-wider text-warning">Next test due</div>
          <div class="mt-1 text-xl font-semibold">{{ $system->next_test_date->format('F Y') }}</div>
          @can('Edit System')
            <div class="mt-3 flex gap-2">
              <button type="button" class="btn btn-xs" data-toggle="modal" data-target="#updateNextTestDateModal">
                @include('partials.icon', ['name' => 'edit', 'iconSize' => 13]) Change
              </button>
              <button type="button" class="btn btn-xs" data-toggle="modal" data-target="#nullifyNextTestDateModal">
                @include('partials.icon', ['name' => 'trash', 'iconSize' => 13]) Clear
              </button>
            </div>
          @endcan
        </section>
      @endif

      @component('components.tw.card', ['title' => 'System Info', 'icon' => 'tag'])
        <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
          <dt class="text-base-content/60">Type</dt><dd>{{ $system->systemType->type }}</dd>
          <dt class="text-base-content/60">Installed</dt><dd>{{ $system->install_date->format('F j, Y') }}</dd>
          <dt class="text-base-content/60">Status</dt>
          <dd>
            @if ($system->is_active)
              <span class="badge badge-soft badge-success badge-sm">Active</span>
            @else
              <span class="badge badge-ghost badge-sm">Inactive</span>
            @endif
          </dd>
          <dt class="text-base-content/60">Installed by SSI</dt><dd>{{ $system->ssi_install == 1 ? 'Yes' : 'No' }}</dd>
          <dt class="text-base-content/60">Tested by SSI</dt><dd>{{ $system->ssi_test_acct == 1 ? 'Yes' : 'No' }}</dd>
        </dl>
        <div class="mt-3 border-t border-base-300 pt-3">@include('partials.tw.meta', ['model' => $system])</div>
      @endcomponent

      @include('partials.tw.notes', ['model' => $system])
    </div>

    <div class="flex min-w-0 flex-col gap-6">
      @component('components.tw.card', ['title' => 'Components', 'icon' => 'component', 'count' => $componentCount, 'flush' => true])
        @slot('actions')
          @can('Attach Component')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#attachComponentModal">
              @include('partials.icon', ['name' => 'plus']) Attach
            </button>
          @endcan
        @endslot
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
      @endcomponent

      @component('components.tw.card', ['id' => 'tests', 'title' => 'Tests & Inspections', 'icon' => 'clipboard', 'count' => $system->tests()->count(), 'flush' => true])
        @slot('actions')
          @can('Create Test')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addTestModal">
              @include('partials.icon', ['name' => 'plus']) Add Test
            </button>
          @endcan
        @endslot
        <div class="table-wrap">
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
      @endcomponent

      @include('systems.partials.documents_panel')

      @component('components.tw.card', ['id' => 'photos', 'title' => 'Photos', 'icon' => 'camera', 'count' => $photos->count()])
        @slot('actions')
          @can('Create System Photo')
            <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSystemPhotoModal">
              @include('partials.icon', ['name' => 'plus']) Add Photo
            </button>
          @endcan
        @endslot
        @if ($photos->count())
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($photos as $photo)
              <a href="{{ $photo->pathToSystemPhoto() }}" class="group flex flex-col gap-1">
                <span class="block aspect-[4/3] overflow-hidden rounded-lg border border-base-300 bg-base-200">
                  <img src="{{ config('constants.PHOTO.thumbnail-url') }}{{ $photo->file_name }}.{{ $photo->ext }}"
                       alt="{{ $photo->caption }}" loading="lazy"
                       class="h-full w-full object-cover transition-transform group-hover:scale-[1.03]">
                </span>
                @if ($photo->caption)
                  <span class="line-clamp-2 text-xs">{{ $photo->caption }}</span>
                @endif
                <span class="text-xs text-base-content/50">{{ $photo->getFilesize() }}</span>
              </a>
            @endforeach
          </div>
        @else
          <p class="text-sm text-base-content/60">No photos yet.</p>
        @endif
      @endcomponent
    </div>
  </div>
</main>

@if ($system->next_test_date)
  @can('Edit System')
    @component('components.tw.modal', ['id' => 'updateNextTestDateModal', 'title' => 'Next test date'])
      <form action="/system/{{ $system->id }}/update_next_test_date" method="POST" class="flex flex-col gap-3">
        {{ csrf_field() }}
        {{ method_field('PUT') }}
        @include('partials.tw.field', ['label' => 'Next test date', 'name' => 'next_test_date', 'type' => 'date', 'value' => $system->next_test_date->format('Y-m-d')])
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
@can('Delete System')
  @component('components.tw.confirm-delete', ['id' => 'deleteSystemModal', 'action' => '/systems/' . $system->id])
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
