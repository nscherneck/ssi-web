{{--
  Pin / unpin button for a customer, site, system, manufacturer, component, job or work order page,
  or for the Jobs / Work Orders list pages.
  Needs: $item (the model) and $type (a key of \App\Pin::TYPES),
  or, for a list page, $pageKey (a key of \App\Pin::PAGES, e.g. 'jobs').
--}}
@php
  $existingPin = !empty($pageKey) ? \App\Pin::findPageFor(Auth::user(), $pageKey) : \App\Pin::findFor(Auth::user(), $item);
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
    @if (!empty($pageKey))
      <input type="hidden" name="page" value="{{ $pageKey }}">
    @else
      <input type="hidden" name="type" value="{{ $type }}">
      <input type="hidden" name="id" value="{{ $item->id }}">
    @endif
    <button type="submit" class="btn btn-sm" title="Add to the Pinned section of your activity page (max {{ \App\Pin::MAX_PER_USER }})">
      @include('partials.icon', ['name' => 'pin']) Pin
    </button>
  </form>
@endif
