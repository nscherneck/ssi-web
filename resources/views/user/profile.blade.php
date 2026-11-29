@extends('layout')

@section('title', 'SSI-Extranet | User Profile')

@section('content')

@include('partials.nav')

<div class="container">

@include('partials.flash')

<div class="row">
  <div class="col-lg-12">
  	
  	<div class="panel panel-primary text-center" style="margin-top: 15px">
	  <div class="panel-heading"><h4>{{ Auth::user()->full_name }}</h4></div>
  	</div> <!-- END OF PANEL -->
  
  </div> <!-- END OF COLUMN -->

</div> <!-- END OF ROW -->

<div class="row">
	
  <div class="col-lg-3 no-gutter-right">
    
    @if (Auth::user()->last_login)
    <div style="margin: 10px" class="text-center">
      <p><small>
        Last Login: {{ Auth::user()->formatted_last_login }}
      </small></p>
    </div>
    @endif
  
    <div class="panel panel-default">
      <!-- Default panel contents -->
      <div class="panel-heading">Account Settings</div>
    
      <!-- List group -->
      <ul class="list-group">
        <li class="list-group-item"><small><a href="/changepassword">Change Password</a></small></li>
      </ul>
    </div>

    <div class="panel panel-default" id="pins">
      <div class="panel-heading">
        @include('partials.icon', ['name' => 'pin'])
        Pinned Links
        <span class="text-muted small pull-right">{{ count($pins) }} / {{ \App\Pin::MAX_PER_USER }}</span>
      </div>

      @if (count($pins))
        <ul class="list-group">
          @foreach ($pins as $pin)
            <li class="list-group-item" style="padding: 8px 10px;">
              <div class="pull-right" style="white-space: nowrap; margin-left: 6px;">
                @unless ($loop->first)
                  <form method="POST" action="{{ route('pins.move', $pin) }}" style="display: inline;">
                    {{ csrf_field() }}
                    <input type="hidden" name="direction" value="up">
                    <button type="submit" class="btn btn-default btn-xs" title="Move up">
                      @include('partials.icon', ['name' => 'arrow-up'])
                    </button>
                  </form>
                @endunless
                @unless ($loop->last)
                  <form method="POST" action="{{ route('pins.move', $pin) }}" style="display: inline;">
                    {{ csrf_field() }}
                    <input type="hidden" name="direction" value="down">
                    <button type="submit" class="btn btn-default btn-xs" title="Move down">
                      @include('partials.icon', ['name' => 'arrow-down'])
                    </button>
                  </form>
                @endunless
                <form method="POST" action="{{ route('pins.destroy', $pin) }}" style="display: inline;">
                  {{ csrf_field() }}
                  {{ method_field('DELETE') }}
                  <button type="submit" class="btn btn-danger btn-xs" title="Unpin">
                    @include('partials.icon', ['name' => 'remove'])
                  </button>
                </form>
              </div>
              <small>
                @include('partials.icon', ['name' => $pin->type, 'iconClass' => 'text-info'])
                <a href="{{ $pin->pinnable->path() }}">{{ $pin->label }}</a><br>
                <span class="text-muted">
                  {{ ucfirst($pin->type) }}
                  @if (! in_array($pin->type, ['customer', 'manufacturer']))
                    &middot; @include('partials.pins.breadcrumb', ['pin' => $pin])
                  @endif
                </span>
              </small>
            </li>
          @endforeach
        </ul>
      @else
        <div class="panel-body">
          <small class="text-muted">
            Nothing pinned yet. Use the <strong>Pin to activity page</strong> button on any
            customer, site, system, manufacturer or component page to add up to {{ \App\Pin::MAX_PER_USER }} links.
          </small>
        </div>
      @endif
    </div>

		
	</div> <!-- END OF COLUMN -->

	<div class="col-lg-9">

	<h4>Recent Activity</h4>
	@include('user.activity_feed.feed')

	</div> <!-- END OF COLUMN -->

</div>


</div> <!-- END OF CONTAINER -->

@stop
