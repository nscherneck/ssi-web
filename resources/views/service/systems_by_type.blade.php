@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | ' . $systemType->type . ' Systems')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $systemType->type,
    'subtitle' => $systems->count() . ' ' . \Illuminate\Support\Str::plural('system', $systems->count()),
    'icon' => 'system',
    'crumbs' => ['Service' => '/service/home', 'Metrics' => route('servicemetrics'), $systemType->type => null],
  ])
  @endcomponent

  @component('ui.card', ['flush' => true])
    @if ($customers->isEmpty())
      <p class="p-4 text-sm text-base-content/60">There are no {{ $systemType->type }} systems.</p>
    @else
      <div class="table-wrap">
        <table class="table table-sm [&_td]:align-top">
          <thead><tr><th>Customer</th><th>Site</th><th>System</th></tr></thead>
          <tbody>
            @foreach ($customers as $customerGroup)
              @php
                $customerRows = $customerGroup['sites']->sum(function ($siteGroup) {
                    return $siteGroup['systems']->count();
                });
              @endphp
              @foreach ($customerGroup['sites'] as $siteIndex => $siteGroup)
                @foreach ($siteGroup['systems'] as $systemIndex => $system)
                  <tr class="{{ $siteIndex === 0 && $systemIndex === 0 ? 'border-t-2 border-t-base-300' : '' }}">
                    @if ($siteIndex === 0 && $systemIndex === 0)
                      <td rowspan="{{ $customerRows }}" class="font-medium">
                        <a href="{{ $customerGroup['customer']->path() }}" class="ssi-link">{{ $customerGroup['customer']->name }}</a>
                      </td>
                    @endif
                    @if ($systemIndex === 0)
                      <td rowspan="{{ $siteGroup['systems']->count() }}">
                        <a href="{{ $siteGroup['site']->path() }}" class="ssi-link">{{ $siteGroup['site']->name }}</a>
                      </td>
                    @endif
                    <td><a href="{{ $system->path() }}" class="ssi-link">{{ $system->name }}</a></td>
                  </tr>
                @endforeach
              @endforeach
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
    @if ($orphanCount > 0)
      <p class="border-t border-base-300 px-4 py-2.5 text-xs text-base-content/60">
        {{ $orphanCount }} {{ \Illuminate\Support\Str::plural('system', $orphanCount) }} of this type
        {{ $orphanCount === 1 ? 'is' : 'are' }} not shown because
        {{ $orphanCount === 1 ? 'its' : 'their' }} site or customer is missing.
      </p>
    @endif
  @endcomponent
</main>
@endsection
