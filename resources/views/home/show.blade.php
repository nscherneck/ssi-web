@extends('layout')

@section('title', 'SSI-Extranet | Home')

@section('content')

@include('partials.nav')

<div class="container">

  @include('partials.flash')

  @if(count($quickLinkCustomers))
    <h5>Quick Links</h5>

    <div class="row" style="margin-bottom: 10px;">
      @foreach($quickLinkCustomers as $label => $customer)
        <div class="col-sm-4">
          <a href="{{ $customer->path() }}" class="panel panel-info"
             style="display: block; text-decoration: none; margin-bottom: 10px;">
            <div class="panel-body" style="padding: 12px 15px;">
              <span class="glyphicon glyphicon-briefcase text-info" aria-hidden="true"></span>
              <strong style="font-size: 16px; margin-left: 6px;">{{ $label }}</strong>
              <span class="glyphicon glyphicon-chevron-right text-muted pull-right" aria-hidden="true"></span>
              <div class="text-muted small" style="margin-top: 4px;">
                {{ $customer->sites_count }} {{ str_plural('site', $customer->sites_count) }}
                &middot;
                {{ $customer->systems_count }} {{ str_plural('system', $customer->systems_count) }}
                @if($customer->name !== $label)
                  &middot; {{ $customer->name }}
                @endif
              </div>
            </div>
          </a>
        </div>
      @endforeach
    </div>
  @endif

      <h5>Recent Activity</h5>

      @include('home.activity_feed.feed')

</div> <!-- END OF CONTAINER -->



@stop
