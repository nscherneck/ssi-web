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

  @if ($primaryPhoto)
    {{-- Info on the left, the primary photo top right (like Random System Pic on the activity page).
         The photo's column is as wide as the photo shown at a fixed height, so a portrait photo
         gets a narrow column (wider info) and a landscape one a wide column.
         On phones the photo goes below the info. The other cards run full width underneath. --}}
    <div class="mb-6 grid grid-cols-1 items-start gap-6 md:grid-cols-[minmax(16rem,1fr)_auto]">
      <div class="flex min-w-0 flex-col gap-6">
        @include('systems.partials.info_column')
      </div>
      @include('systems.partials.primary_photo')
    </div>
    <div class="flex min-w-0 flex-col gap-6">
      @include('systems.partials.main_cards')
    </div>
  @else
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,3fr)]">
      <div class="flex min-w-0 flex-col gap-6">
        @include('systems.partials.info_column')
      </div>
      <div class="flex min-w-0 flex-col gap-6">
        @include('systems.partials.main_cards')
      </div>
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
