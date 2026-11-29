@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Work Order')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Work Order ' . $workOrder->work_order_number,
    'subtitle' => $workOrder->title,
    'icon' => 'clipboard',
    'crumbs' => ['Work Orders' => '/workorders', $workOrder->work_order_number => null],
  ])
    {{-- Edit, Close and Delete aren't wired up yet. --}}
    <button type="button" class="btn btn-sm" disabled>@include('partials.icon', ['name' => 'edit']) Edit</button>
    <button type="button" class="btn btn-sm" disabled>@include('partials.icon', ['name' => 'check-circle']) Close</button>
    <button type="button" class="btn btn-sm text-error" disabled>@include('partials.icon', ['name' => 'trash']) Delete</button>
  @endcomponent

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
    <div class="flex min-w-0 flex-col gap-6">
      @component('ui.card', ['title' => 'Scope of work', 'icon' => 'notes'])
        <div class="text-sm leading-relaxed">{!! nl2br(e($workOrder->scope_of_work)) !!}</div>
      @endcomponent
      @if ($workOrder->resolution)
        @component('ui.card', ['title' => 'Resolution', 'icon' => 'check-circle'])
          <div class="text-sm leading-relaxed">{!! nl2br(e($workOrder->resolution)) !!}</div>
        @endcomponent
      @endif
    </div>

    @component('ui.card', ['title' => 'Details', 'icon' => 'tag'])
      <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1.5 text-sm">
        <dt class="text-base-content/60">Customer</dt><dd><a href="{{ $workOrder->site->customer->path() }}" class="ssi-link">{{ $workOrder->site->customer->name }}</a></dd>
        <dt class="text-base-content/60">Site</dt><dd><a href="{{ $workOrder->site->path() }}" class="ssi-link">{{ $workOrder->site->name }}</a></dd>
        <dt class="text-base-content/60">Assigned</dt><dd>{{ $workOrder->assignedTechnician->full_name }}</dd>
        <dt class="text-base-content/60">Type</dt><dd>{{ $workOrder->type->name }}</dd>
        <dt class="text-base-content/60">Status</dt><dd><span class="badge badge-ghost badge-sm">{{ $workOrder->status->status }}</span></dd>
        <dt class="text-base-content/60">Billing</dt><dd>{{ $workOrder->billingStatus->status }}</dd>
        @if ($workOrder->customer_purchase_order)
          <dt class="text-base-content/60">PO / ref</dt><dd>{{ $workOrder->customer_purchase_order }}</dd>
        @endif
        @if ($workOrder->point_of_contact)
          <dt class="text-base-content/60">Contact</dt><dd>{{ $workOrder->point_of_contact }}</dd>
        @endif
      </dl>
      <p class="mt-3 border-t border-base-300 pt-3 text-xs text-base-content/60">
        Created {{ $workOrder->created_at->diffForHumans() }}@if ($workOrder->createdBy) by {{ $workOrder->createdBy->full_name }}@endif
      </p>
    @endcomponent
  </div>
</main>
@endsection
