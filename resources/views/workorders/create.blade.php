@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | New Work Order')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'New Work Order',
    'icon' => 'clipboard',
    'subtitle' => 'Its ID (' . \App\WorkOrder::nextNumber() . ' or the next free one) is given when you save.',
    'crumbs' => ['Work Orders' => '/workorders', 'New' => null],
  ])
  @endcomponent

  @component('ui.card')
    <form action="/workorders" method="POST" class="flex flex-col gap-4">
      {{ csrf_field() }}
      @include('workorders.partials.form')
      <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : '/workorders' }}" class="btn">Cancel</a>
        <button type="submit" class="btn btn-primary">Create Work Order</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
