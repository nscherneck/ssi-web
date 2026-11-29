{{--
  Breadcrumbs + page title. Needs: $title. Optional: $crumbs ([label => url or null, ...]),
  $icon (partials.icon name), $subtitle. Anything between the tags shows as buttons beside the title:
    @component('components.tw.page-header', ['title' => 'Customers', 'icon' => 'customer'])
      <button ...>New Customer</button>
    @endcomponent
--}}
<div class="flex flex-col gap-2">
  @if (!empty($crumbs))
    <nav class="trail text-[0.8125rem]" aria-label="Breadcrumb">
      @foreach ($crumbs as $label => $url)
        @if ($url)
          <a href="{{ $url }}" class="ssi-link">{{ $label }}</a>
        @else
          <span class="text-base-content/60">{{ $label }}</span>
        @endif
      @endforeach
    </nav>
  @endif
  <div class="flex flex-wrap items-center gap-3">
    @if (!empty($icon))
      <span class="grid h-11 w-11 flex-none place-items-center rounded-xl bg-info/10 text-info">
        @include('partials.icon', ['name' => $icon, 'iconSize' => 22])
      </span>
    @endif
    <div class="min-w-0 flex-1">
      <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
      @if (!empty($subtitle))
        <p class="text-sm text-base-content/60">{{ $subtitle }}</p>
      @endif
    </div>
    @if (trim($slot) !== '')
      <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">{{ $slot }}</div>
    @endif
  </div>
</div>
