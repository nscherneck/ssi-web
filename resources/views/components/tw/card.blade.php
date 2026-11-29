{{--
  Titled card (replaces Bootstrap's panel). Usage:
    @component('components.tw.card', ['title' => 'Systems', 'icon' => 'system', 'count' => 4])
      @slot('actions') ...buttons... @endslot   (optional, top right)
      ...body...
    @endcomponent
  Optional: 'flush' => true when the body is a table (no inner padding), 'id'.
--}}
<section @if (!empty($id)) id="{{ $id }}" @endif class="min-w-0 overflow-hidden rounded-box border border-base-300 bg-base-100 shadow-xs">
  @if (!empty($title))
    <header class="flex min-h-12 items-center gap-2 border-b border-base-300 px-4 py-2">
      @if (!empty($icon))
        <span class="text-info">@include('partials.icon', ['name' => $icon])</span>
      @endif
      <h2 class="font-semibold">{{ $title }}</h2>
      @if (isset($count))
        <span class="badge badge-ghost badge-sm num">{{ $count }}</span>
      @endif
      @if (isset($actions))
        <div class="ml-auto flex items-center gap-1">{{ $actions }}</div>
      @endif
    </header>
  @endif
  <div class="{{ !empty($flush) ? '' : 'p-4' }}">
    {{ $slot }}
  </div>
</section>
