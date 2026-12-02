@extends('admin.home')

@section('admin-title')
  Job Statuses
@endsection

@php
  // Listed in full so Tailwind keeps these badge classes in the built CSS:
  // badge-info badge-warning badge-success badge-error badge-primary badge-secondary badge-neutral
  $jsColorSelect = function ($selected, $id) {
      $html = '<select name="color" id="' . $id . '" class="select w-full">';
      foreach (\App\JobStatus::COLORS as $key => $label) {
          $html .= '<option value="' . $key . '"' . ($selected === $key ? ' selected' : '') . '>' . e($label) . '</option>';
      }
      return $html . '</select>';
  };
@endphp

@section('admin-content')
  <p class="text-sm text-base-content/70">
    The first status is the one new jobs start in, and the one the Jobs page shows by default.
    Renaming a status renames it on every job that has it.
  </p>

  <form method="POST" action="/admin/jobstatuses" class="flex flex-col gap-2 sm:flex-row sm:items-end">
    {{ csrf_field() }}
    <label class="flex flex-1 flex-col gap-1 sm:max-w-xs">
      <span class="text-sm font-medium">Name</span>
      <input type="text" name="name" value="{{ old('name') }}" maxlength="20" required autocomplete="off" placeholder="e.g. Scheduled"
             class="input w-full {{ $errors->has('name') ? 'input-error' : '' }}">
    </label>
    <label class="flex flex-col gap-1 sm:w-40">
      <span class="text-sm font-medium">Color</span>
      {!! $jsColorSelect(old('color', 'neutral'), 'new-status-color') !!}
    </label>
    <button type="submit" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) Add Job Status</button>
  </form>
  @if ($errors->any())
    <p class="-mt-4 text-xs text-error">{{ $errors->first() }}</p>
  @endif

  @component('ui.card', ['flush' => true])
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr><th>Order</th><th>ID</th><th>Status</th><th class="text-right">Jobs</th><th></th></tr>
        </thead>
        <tbody>
          @foreach ($statuses as $i => $status)
            <tr class="hover:bg-base-200/60">
              <td class="whitespace-nowrap">
                <div class="join">
                  @foreach (['up' => 'arrow-up', 'down' => 'arrow-down'] as $jsDir => $jsIcon)
                    <form method="POST" action="/admin/jobstatuses/{{ $status->id }}/move" class="join-item">
                      {{ csrf_field() }}
                      {{ method_field('PUT') }}
                      <input type="hidden" name="direction" value="{{ $jsDir }}">
                      <button type="submit" class="btn btn-ghost btn-xs btn-square"
                              aria-label="Move {{ $status->name }} {{ $jsDir }}"
                              @disabled(($jsDir === 'up' && $i === 0) || ($jsDir === 'down' && $i === $statuses->count() - 1))>
                        @include('partials.icon', ['name' => $jsIcon, 'iconSize' => 12])
                      </button>
                    </form>
                  @endforeach
                </div>
              </td>
              <td class="num whitespace-nowrap text-base-content/70">{{ $status->number }}</td>
              <td class="min-w-40">
                <span class="badge badge-soft badge-sm {{ \App\JobStatus::badgeFor($status->name) }}">{{ $status->name }}</span>
                @if ($i === 0)<span class="ml-1 text-xs text-base-content/60">default</span>@endif
              </td>
              <td class="num pr-7 text-right">
                @if ($status->jobs_count)
                  <a href="/jobs?status={{ urlencode($status->name) }}" class="ssi-link">{{ $status->jobs_count }}</a>
                @else
                  <span class="text-base-content/40">0</span>
                @endif
              </td>
              <td class="whitespace-nowrap text-right">
                <button type="button" class="btn btn-ghost btn-xs" data-toggle="modal" data-target="#editStatus{{ $status->id }}">
                  @include('partials.icon', ['name' => 'edit', 'iconSize' => 12]) Edit
                </button>
                <button type="button" class="btn btn-ghost btn-xs text-error" data-toggle="modal" data-target="#deleteStatus{{ $status->id }}">
                  @include('partials.icon', ['name' => 'trash', 'iconSize' => 12]) Delete
                </button>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endcomponent

  @foreach ($statuses as $status)
    @component('ui.modal', ['id' => 'editStatus' . $status->id, 'title' => 'Edit Job Status'])
      <form action="/admin/jobstatuses/{{ $status->id }}" method="POST" class="flex flex-col gap-3">
        {{ csrf_field() }}
        {{ method_field('PUT') }}
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Name<span class="text-error"> *</span></span>
          <input type="text" name="name" value="{{ $status->name }}" maxlength="20" required autocomplete="off" class="input w-full">
        </label>
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Color</span>
          {!! $jsColorSelect($status->color, 'status-color-' . $status->id) !!}
        </label>
        @if ($status->jobs_count)
          <p class="text-xs text-base-content/60">A new name is also given to the {{ $status->jobs_count }} {{ \Illuminate\Support\Str::plural('job', $status->jobs_count) }} with this status.</p>
        @endif
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    @endcomponent
    @component('ui.confirm-delete', ['id' => 'deleteStatus' . $status->id, 'action' => '/admin/jobstatuses/' . $status->id])
      This deletes the {{ $status->name }} status. A status that jobs still have can't be deleted.
    @endcomponent
  @endforeach
@endsection
