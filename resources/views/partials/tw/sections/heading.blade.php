{{-- Heading of one section of a settings-style panel: title, one-line description, and any
     buttons passed between the tags. Needs $tab ([label, icon, count, description]). --}}
<div class="mb-4 flex flex-wrap items-start justify-between gap-3">
  <div class="min-w-0">
    <h2 class="font-semibold">{{ $tab[0] }}</h2>
    <p class="text-sm text-base-content/60">{{ $tab[3] }}</p>
  </div>
  @if (isset($slot) && trim($slot) !== '')
    <div class="flex flex-wrap gap-2">{{ $slot }}</div>
  @endif
</div>
