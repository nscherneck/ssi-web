{{--
  Pin / unpin button for a customer, site, system, manufacturer or component page.
  Needs: $item (the model) and $type (a key of \App\Pin::TYPES).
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
        @include('partials.icon', ['name' => 'pin']) Pinned &middot; Unpin
      </button>
    </form>
  @else
    <form method="POST" action="{{ route('pins.store') }}" style="display: inline;">
      {{ csrf_field() }}
      <input type="hidden" name="type" value="{{ $type }}">
      <input type="hidden" name="id" value="{{ $item->id }}">
      <button type="submit" class="btn btn-default btn-xs" title="Add to the Pinned section of your activity page (max {{ \App\Pin::MAX_PER_USER }})">
        @include('partials.icon', ['name' => 'pin']) Pin to activity page
      </button>
    </form>
  @endif
</div>
