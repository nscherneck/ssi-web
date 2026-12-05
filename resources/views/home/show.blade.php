@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Home')

@section('content')
<main class="mx-auto flex max-w-6xl flex-col gap-7 pb-28 pt-5 md:pb-12"
      style="padding-left: max(1rem, env(safe-area-inset-left, 0px)); padding-right: max(1rem, env(safe-area-inset-right, 0px));">

  @include('partials.tw.flash')

  @php $greetingNow = now('America/Los_Angeles'); @endphp
  <h1 class="text-2xl font-semibold tracking-tight">Hi, {{ Auth::user()->first_name }}. <span class="font-normal text-base-content/70">It's <time id="greeting-now" datetime="{{ $greetingNow->toIso8601String() }}">{{ $greetingNow->format('l F jS, Y g:ia') }}</time></span></h1>

  {{-- Quick Links stacked on the left, Nearby Sites on the right. On phones Nearby Sites stays first, as before.
       If only one of them is there it takes the full width (Quick Links then go three across). --}}
  @php
    $showQuickLinks = count($quickLinkCustomers) > 0;
    $showNearby = Auth::user()->can('View Site');
    $quickAndNearby = $showQuickLinks && $showNearby;
  @endphp
  @if ($showQuickLinks || $showNearby)
  <div class="grid grid-cols-1 items-start gap-7 {{ $quickAndNearby ? 'md:grid-cols-[minmax(14rem,18rem)_minmax(0,1fr)]' : '' }}">
  @if ($showQuickLinks)
    <section aria-labelledby="h-quick" class="min-w-0">
      <h2 id="h-quick" class="section-title">Quick Links</h2>
      <div class="grid grid-cols-1 gap-3 {{ $quickAndNearby ? '' : 'sm:grid-cols-3' }}">
        @foreach ($quickLinkCustomers as $label => $customer)
          <a href="{{ $customer->path() }}"
             class="group flex items-center gap-3 rounded-box border-2 border-base-300 bg-base-100 p-4 shadow-xs transition-colors hover:border-info/60">
            <span class="grid h-10 w-10 flex-none place-items-center rounded-lg bg-info/10 text-info">
              @include('partials.icon', ['name' => 'customer', 'iconSize' => 20])
            </span>
            <span class="min-w-0 flex-1">
              <span class="block text-lg font-semibold leading-tight">{{ $label }}</span>
              <span class="mt-0.5 block truncate text-xs text-base-content/60">
                <span class="num">{{ $customer->sites_count }}</span> {{ \Illuminate\Support\Str::plural('site', $customer->sites_count) }}
                &middot;
                <span class="num">{{ $customer->systems_count }}</span> {{ \Illuminate\Support\Str::plural('system', $customer->systems_count) }}
              </span>
            </span>
            @include('partials.icon', ['name' => 'chevron-right', 'iconClass' => 'text-base-content/40 transition-transform group-hover:translate-x-0.5'])
          </a>
        @endforeach
      </div>
    </section>
  @endif

  @if ($showNearby)
    <div class="order-first min-w-0 md:order-none">
      @include('home.nearest_sites')
    </div>
  @endif
  </div>
  @endif

  @if (count($pins) || $randomSystemPhoto)
    {{-- Pinned on the left, Random System Pic on the right. On phones the pic goes below Pinned.
         If only one of them is there it takes the full width.
         When both are there, the photo's column is as wide as the photo shown at a fixed height,
         so a portrait photo gets a narrow column (wider pins) and a landscape one a wide column. --}}
    <div class="grid grid-cols-1 items-start gap-7 {{ count($pins) && $randomSystemPhoto ? 'md:grid-cols-[minmax(16rem,1fr)_auto]' : '' }}">
      @if (count($pins))
        <section aria-labelledby="h-pinned" class="@container min-w-0 {{ $randomSystemPhoto ? '' : 'md:col-span-2' }}">
          <h2 id="h-pinned" class="section-title">
            Pinned
            <span class="aside text-base-content/60">
              <span class="num">{{ count($pins) }}</span> of {{ \App\Pin::MAX_PER_USER }} &middot;
              <a href="{{ route('profile') }}#pins" class="ssi-link">manage</a>
            </span>
          </h2>
          {{-- Compact tiles; the number of columns follows the width this section gets
               (container queries), so it works beside the photo and full width alike. --}}
          <div class="grid grid-cols-1 gap-1.5 @lg:grid-cols-2 @3xl:grid-cols-3 @5xl:grid-cols-4">
            @foreach ($pins as $pin)
              <div class="relative flex items-center gap-2.5 rounded-field border border-base-300 bg-base-100 py-1.5 pl-2 pr-8 shadow-xs">
                <span class="grid h-7 w-7 flex-none place-items-center rounded-md bg-info/10 text-info">
                  @include('partials.icon', ['name' => $pin->icon, 'iconSize' => 14])
                </span>
                <a href="{{ $pin->url }}" class="min-w-0 flex-1 leading-tight">
                  <span class="block truncate text-sm font-semibold">{{ $pin->label }}</span>
                  <span class="block truncate text-xs text-base-content/60">
                    {{ $pin->type_label }}
                    @if (! in_array($pin->type, ['customer', 'manufacturer', 'page']))
                      &middot; @include('partials.pins.breadcrumb', ['pin' => $pin])
                    @endif
                  </span>
                </a>
                <form method="POST" action="{{ route('pins.destroy', $pin) }}" class="absolute right-1 top-1/2 -translate-y-1/2">
                  {{ csrf_field() }}
                  {{ method_field('DELETE') }}
                  <button type="submit" class="btn btn-ghost btn-xs btn-square text-base-content/50"
                          title="Unpin {{ $pin->label }}" aria-label="Unpin {{ $pin->label }}">
                    @include('partials.icon', ['name' => 'remove', 'iconSize' => 14])
                  </button>
                </form>
              </div>
            @endforeach
          </div>
        </section>
      @endif

      @if ($randomSystemPhoto)
        @php
          $photoSystem = $randomSystemPhoto->photoable;
          $photoSite = $photoSystem->site;
          $photoCustomer = $photoSite->customer;
        @endphp
        <section aria-labelledby="h-photo" class="min-w-0">
          <h2 id="h-photo" class="section-title">
            Random System Pic
            <a href="{{ url('/') }}" class="aside ssi-link inline-flex items-center gap-1">
              @include('partials.icon', ['name' => 'refresh', 'iconSize' => 13]) another
            </a>
          </h2>
          <figure class="overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs">
            <a href="{{ $randomSystemPhoto->pathToSystemPhoto() }}" title="Open photo" class="block p-3">
              <img src="{{ config('constants.PHOTO.url') }}{{ $randomSystemPhoto->file_name }}.{{ $randomSystemPhoto->ext }}"
                   alt="{{ $randomSystemPhoto->caption ?: $photoSystem->name }}"
                   class="mx-auto block max-h-[420px] w-auto max-w-full rounded-lg object-contain
                          {{ count($pins) ? 'md:h-[22rem] md:max-h-none md:max-w-[min(44rem,55vw)] md:object-cover' : '' }}">
            </a>
            {{-- w-0 min-w-full: the caption wraps to the photo's width instead of widening the column. --}}
            <figcaption class="flex w-0 min-w-full flex-col gap-1 border-t border-base-300 px-4 py-3">
              <div class="trail text-[0.8125rem]">
                <a href="{{ $photoCustomer->path() }}" class="ssi-link">{{ $photoCustomer->name }}</a>
                <a href="{{ $photoSite->path() }}" class="ssi-link">{{ $photoSite->name }}</a>
                <a href="{{ $photoSystem->path() }}" class="ssi-link font-medium">{{ $photoSystem->name }}</a>
              </div>
              @if ($randomSystemPhoto->caption)
                <div class="text-xs text-base-content/60">{{ $randomSystemPhoto->caption }}</div>
              @endif
            </figcaption>
          </figure>
        </section>
      @endif
    </div>
  @endif

  <section aria-labelledby="h-activity" class="min-w-0">
    <h2 id="h-activity" class="section-title">Recent Activity</h2>
    @include('home.feed.feed')
  </section>

</main>
@stop

@push('scripts')
<script>
  // Keep the greeting's Pacific date and time current, using the viewer's clock.
  (function () {
    var el = document.getElementById('greeting-now');
    if (!el || !window.Intl || !Intl.DateTimeFormat.prototype.formatToParts) return;
    var fmt = new Intl.DateTimeFormat('en-US', {
      timeZone: 'America/Los_Angeles', weekday: 'long', month: 'long', day: 'numeric',
      year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true
    });
    function ordinal(n) {
      var s = ['th', 'st', 'nd', 'rd'], v = n % 100;
      return n + (s[(v - 20) % 10] || s[v] || s[0]);
    }
    function render() {
      var p = {};
      fmt.formatToParts(new Date()).forEach(function (x) { p[x.type] = x.value; });
      el.textContent = p.weekday + ' ' + p.month + ' ' + ordinal(+p.day) + ', ' + p.year + ' ' +
        p.hour + ':' + p.minute + (p.dayPeriod || '').toLowerCase();
      setTimeout(render, 60000 - (Date.now() % 60000) + 50);
    }
    render();
  })();
</script>
@endpush
