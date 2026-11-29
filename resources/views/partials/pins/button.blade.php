{{--
  Pin / unpin button for a customer, site or system page.
  Needs: $item (the model) and $type ('customer', 'site' or 'system').
--}}
@php
  $existingPin = \App\Pin::findFor(Auth::user(), $item);
@endphp

<div class="text-center" style="margin: -10px 0 15px;">
  @if ($existingPin)
    <form method="POST" action="{{ route('pins.destroy', $existingPin) }}" style="display: inline;">
      {{ csrf_field() }}
      {{ method_field('DELETE') }}
      <button type="submit" class="btn btn-info btn-xs" title="Remove from the Pinned section of your activity page">
        <span class="glyphicon glyphicon-pushpin" aria-hidden="true"></span> Pinned &middot; Unpin
      </button>
    </form>
  @else
    <form method="POST" action="{{ route('pins.store') }}" style="display: inline;">
      {{ csrf_field() }}
      <input type="hidden" name="type" value="{{ $type }}">
      <input type="hidden" name="id" value="{{ $item->id }}">
      <button type="submit" class="btn btn-default btn-xs" title="Add to the Pinned section of your activity page (max {{ \App\Pin::MAX_PER_USER }})">
        <span class="glyphicon glyphicon-pushpin" aria-hidden="true"></span> Pin to activity page
      </button>
    </form>
  @endif
</div>
