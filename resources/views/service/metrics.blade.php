@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Service Metrics')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Service Metrics',
    'icon' => 'clipboard',
    'crumbs' => ['Service' => '/service/home', 'Metrics' => null],
  ])
  @endcomponent

  <div class="mx-auto w-full max-w-3xl">
    @component('ui.card', ['title' => 'Systems by type', 'icon' => 'system', 'count' => $systemsCount])
      <p class="mb-3 text-xs text-base-content/60">Click a slice to list its systems.</p>
      <canvas id="myDonutChart" width="500" height="300"></canvas>
    @endcomponent
  </div>
</main>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.4.0/Chart.bundle.min.js"></script>
@include('scripts.systems_by_type_chart')
@endpush
