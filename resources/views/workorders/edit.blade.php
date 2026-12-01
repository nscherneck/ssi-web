@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Edit ' . $workOrder->number)

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Edit ' . $workOrder->number,
    'icon' => 'clipboard',
    'crumbs' => ['Work Orders' => '/workorders', $workOrder->number => $workOrder->path(), 'Edit' => null],
  ])
  @endcomponent

  @component('ui.card')
    <form action="{{ $workOrder->path() }}" method="POST" class="flex flex-col gap-4">
      {{ csrf_field() }}
      {{ method_field('PUT') }}
      @include('workorders.partials.form')
      <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
        <a href="{{ $workOrder->path() }}" class="btn">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
