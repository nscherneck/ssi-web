@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Work Orders')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', ['title' => 'Work Orders', 'subtitle' => $workOrders->count() . ' open and closed', 'icon' => 'clipboard'])
    <a href="/workorders/create" class="btn btn-sm btn-primary">@include('partials.icon', ['name' => 'plus']) New Work Order</a>
  @endcomponent

  @component('ui.card', ['flush' => true])
    @if ($workOrders->count())
      <div class="table-wrap">
        <table class="table table-sm">
          <thead>
            <tr><th>WO #</th><th>Title</th><th>Assigned</th><th>Type</th><th>Status</th><th>Billing</th><th>Created</th></tr>
          </thead>
          <tbody>
            @foreach ($workOrders as $workOrder)
              <tr class="hover:bg-base-200/60">
                <td class="whitespace-nowrap font-medium"><a href="{{ $workOrder->path() }}" class="ssi-link">{{ $workOrder->work_order_number }}</a></td>
                <td class="min-w-64">
                  <div class="font-medium">{{ $workOrder->title }}</div>
                  <div class="trail text-xs text-base-content/60">
                    <a href="{{ $workOrder->site->customer->path() }}" class="ssi-link">{{ $workOrder->site->customer->name }}</a>
                    <a href="{{ $workOrder->site->path() }}" class="ssi-link">{{ $workOrder->site->name }}</a>
                  </div>
                </td>
                <td class="whitespace-nowrap">{{ $workOrder->assignedTechnician->first_name }}</td>
                <td class="whitespace-nowrap">{{ $workOrder->type->name }}</td>
                <td><span class="badge badge-ghost badge-sm whitespace-nowrap">{{ $workOrder->status->status }}</span></td>
                <td class="whitespace-nowrap">{{ $workOrder->billingStatus->status }}</td>
                <td class="whitespace-nowrap text-xs text-base-content/60">{{ $workOrder->created_at->diffForHumans() }} by {{ $workOrder->createdBy->first_name }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="p-4 text-sm text-base-content/60">No work orders yet.</p>
    @endif
  @endcomponent
</main>
@endsection
