@extends('layout')

@section('title', 'SSI-Extranet | ' . $systemType->type . ' Systems')

@section('head')

  <style type="text/css">
     body { background: #5F98B9 !important; } /* Same background as the Service Metrics page */
     .systems-by-type td { vertical-align: top !important; }
  </style>

@stop

@section('content')

@include('partials.nav')

<div class="container" style="margin-top: 15px">

  @include('partials.flash')

  <div class="panel panel-default">

    <div class="panel-heading">
      <a href="{{ route('servicemetrics') }}">Service Metrics</a>
      {!! config('constants.SEPARATOR') !!}
      <i class="fa fa-pie-chart" aria-hidden="true"></i>
      <strong>{{ $systemType->type }}</strong>
      ({{ $systems->count() }} {{ str_plural('system', $systems->count()) }})
    </div>

    @if($customers->isEmpty())

      <div class="panel-body">
        <p class="text-muted">There are no {{ $systemType->type }} systems.</p>
      </div>

    @else

      <div class="table-responsive">
        <table class="table table-condensed table-bordered systems-by-type" style="margin-bottom: 0;">
          <thead>
            <tr>
              <th>Customer</th>
              <th>Site</th>
              <th>System</th>
            </tr>
          </thead>
          <tbody>
            @foreach($customers as $customerGroup)
              @php
                $customerRows = $customerGroup['sites']->sum(function ($siteGroup) {
                    return $siteGroup['systems']->count();
                });
              @endphp
              @foreach($customerGroup['sites'] as $siteIndex => $siteGroup)
                @foreach($siteGroup['systems'] as $systemIndex => $system)
                  <tr>
                    @if($siteIndex === 0 && $systemIndex === 0)
                      <td rowspan="{{ $customerRows }}">
                        <a href="{{ $customerGroup['customer']->path() }}">
                          {{ $customerGroup['customer']->name }}
                        </a>
                      </td>
                    @endif
                    @if($systemIndex === 0)
                      <td rowspan="{{ $siteGroup['systems']->count() }}">
                        <a href="{{ $siteGroup['site']->path() }}">
                          {{ $siteGroup['site']->name }}
                        </a>
                      </td>
                    @endif
                    <td>
                      <a href="{{ $system->path() }}">
                        {{ $system->name }}
                      </a>
                    </td>
                  </tr>
                @endforeach
              @endforeach
            @endforeach
          </tbody>
        </table>
      </div>

    @endif

    @if($orphanCount > 0)
      <div class="panel-footer text-muted small">
        {{ $orphanCount }} {{ str_plural('system', $orphanCount) }} of this type
        {{ $orphanCount === 1 ? 'is' : 'are' }} not shown because
        {{ $orphanCount === 1 ? 'its' : 'their' }} site or customer is missing.
      </div>
    @endif

  </div> <!-- END OF PANEL -->

</div> <!-- END OF CONTAINER -->

@stop
