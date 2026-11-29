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
              @include('partials.icon', ['name' => 'customer', 'iconClass' => 'text-info'])
              <strong style="font-size: 16px; margin-left: 6px;">{{ $label }}</strong>
              @include('partials.icon', ['name' => 'chevron-right', 'iconClass' => 'text-muted pull-right'])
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

  @if(count($pins))
    <h5>
      Pinned
      <small><a href="{{ route('profile') }}#pins">manage</a></small>
    </h5>

    <div class="row" style="margin-bottom: 10px;">
      @foreach($pins as $pin)
        <div class="col-sm-4">
          <div class="panel panel-default" style="margin-bottom: 10px;">
            <div class="panel-body" style="padding: 12px 15px;">
              <form method="POST" action="{{ route('pins.destroy', $pin) }}" class="pull-right" style="margin: -4px -6px 0 6px;">
                {{ csrf_field() }}
                {{ method_field('DELETE') }}
                <button type="submit" class="btn btn-link btn-xs text-muted" title="Unpin {{ $pin->pinnable->name }}"
                        aria-label="Unpin {{ $pin->pinnable->name }}">
                  @include('partials.icon', ['name' => 'remove'])
                </button>
              </form>
              <a href="{{ $pin->pinnable->path() }}" style="display: block; text-decoration: none;">
                @if($pin->type === 'customer')
                  @include('partials.icon', ['name' => 'customer', 'iconClass' => 'text-info'])
                @elseif($pin->type === 'site')
                  @include('partials.icon', ['name' => 'site', 'iconClass' => 'text-info'])
                @else
                  @include('partials.icon', ['name' => 'system', 'iconClass' => 'text-info'])
                @endif
                <strong style="font-size: 16px; margin-left: 6px;">{{ $pin->pinnable->name }}</strong>
                <div class="text-muted small" style="margin-top: 4px;">
                  {{ ucfirst($pin->type) }}
                  @if($pin->type !== 'customer')
                    &middot; @include('partials.pins.breadcrumb', ['pin' => $pin])
                  @endif
                </div>
              </a>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  @if($randomSystemPhoto)
    @php
      $photoSystem = $randomSystemPhoto->photoable;
      $photoSite = $photoSystem->site;
      $photoCustomer = $photoSite->customer;
    @endphp

    <h5>Random System Pic</h5>

    <div class="panel panel-info" style="margin-bottom: 20px;">
      <div class="panel-body text-center" style="padding: 10px;">
        <a href="{{ $photoSystem->path() }}" title="{{ $photoSystem->name }}">
          <img
            src="{{ config('constants.PHOTO.url') }}{{ $randomSystemPhoto->file_name }}.{{ $randomSystemPhoto->ext }}"
            alt="{{ $randomSystemPhoto->caption ?: $photoSystem->name }}"
            class="img-responsive img-rounded center-block"
            style="max-height: 400px;"
          >
        </a>
      </div>
      <div class="panel-footer" style="padding: 0;">
        <ol class="breadcrumb small" style="margin-bottom: 0; background: none;">
          <li><a href="{{ $photoCustomer->path() }}">{{ $photoCustomer->name }}</a></li>
          <li><a href="{{ $photoSite->path() }}">{{ $photoSite->name }}</a></li>
          <li><a href="{{ $photoSystem->path() }}">{{ $photoSystem->name }}</a></li>
        </ol>
      </div>
    </div>
  @endif

      <h5>Recent Activity</h5>

      @include('home.activity_feed.feed')

</div> <!-- END OF CONTAINER -->



@stop
