@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Profile')

@section('content')
@php $me = Auth::user(); @endphp
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => $me->full_name,
    'subtitle' => $me->last_login ? 'Last login ' . $me->formatted_last_login : null,
    'icon' => 'user',
  ])
    <a href="/changepassword" class="btn btn-sm">@include('partials.icon', ['name' => 'shield']) Change Password</a>
  @endcomponent

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
    @component('ui.card', ['id' => 'pins', 'title' => 'Pinned links', 'icon' => 'pin', 'count' => count($pins) . ' / ' . \App\Pin::MAX_PER_USER, 'flush' => true])
      @if (count($pins))
        <ul>
          @foreach ($pins as $pin)
            <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
              <span class="text-info">@include('partials.icon', ['name' => $pin->type])</span>
              <div class="min-w-0 flex-1">
                <a href="{{ $pin->pinnable->path() }}" class="ssi-link block truncate font-medium">{{ $pin->label }}</a>
                <div class="truncate text-xs text-base-content/60">
                  {{ ucfirst($pin->type) }}
                  @if (! in_array($pin->type, ['customer', 'manufacturer']))
                    &middot; @include('partials.pins.breadcrumb', ['pin' => $pin])
                  @endif
                </div>
              </div>
              <div class="flex flex-none items-center gap-1">
                @unless ($loop->first)
                  <form method="POST" action="{{ route('pins.move', $pin) }}">
                    {{ csrf_field() }}
                    <input type="hidden" name="direction" value="up">
                    <button type="submit" class="btn btn-ghost btn-xs btn-square" title="Move up" aria-label="Move {{ $pin->label }} up">@include('partials.icon', ['name' => 'arrow-up', 'iconSize' => 14])</button>
                  </form>
                @endunless
                @unless ($loop->last)
                  <form method="POST" action="{{ route('pins.move', $pin) }}">
                    {{ csrf_field() }}
                    <input type="hidden" name="direction" value="down">
                    <button type="submit" class="btn btn-ghost btn-xs btn-square" title="Move down" aria-label="Move {{ $pin->label }} down">@include('partials.icon', ['name' => 'arrow-down', 'iconSize' => 14])</button>
                  </form>
                @endunless
                <form method="POST" action="{{ route('pins.destroy', $pin) }}">
                  {{ csrf_field() }}
                  {{ method_field('DELETE') }}
                  <button type="submit" class="btn btn-ghost btn-xs btn-square text-error" title="Unpin" aria-label="Unpin {{ $pin->label }}">@include('partials.icon', ['name' => 'close', 'iconSize' => 14])</button>
                </form>
              </div>
            </li>
          @endforeach
        </ul>
      @else
        <p class="p-4 text-sm text-base-content/60">
          Nothing pinned yet. Use the <strong>Pin</strong> button on any customer, site, system, manufacturer
          or component page to add up to {{ \App\Pin::MAX_PER_USER }} links to your activity page.
        </p>
      @endif
    @endcomponent

    <section class="min-w-0">
      <h2 class="section-title">Your recent activity</h2>
      @include('home.feed.feed')
    </section>
  </div>
</main>
@endsection
