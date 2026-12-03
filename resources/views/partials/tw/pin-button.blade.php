{{--
  Pin / unpin button for a customer, site, system, manufacturer, component, job or work order page.
  Needs: $item (the model) and $type (a key of \App\Pin::TYPES).
--}}
@php
  $existingPin = \App\Pin::findFor(Auth::user(), $item);
@endphp
@if ($existingPin)
  <form method="POST" action="{{ route('pins.destroy', $existingPin) }}" class="inline">
    {{ csrf_field() }}
    {{ method_field('DELETE') }}
    <button type="submit" class="btn btn-sm btn-soft btn-info" title="Remove from the Pinned section of your activity page">
      @include('partials.icon', ['name' => 'pin']) Pinned
    </button>
  </form>
@else
  <form method="POST" action="{{ route('pins.store') }}" class="inline">
    {{ csrf_field() }}
    <input type="hidden" name="type" value="{{ $type }}">
    <input type="hidden" name="id" value="{{ $item->id }}">
    <button type="submit" class="btn btn-sm" title="Add to the Pinned section of your activity page (max {{ \App\Pin::MAX_PER_USER }})">
      @include('partials.icon', ['name' => 'pin']) Pin
    </button>
  </form>
@endif
