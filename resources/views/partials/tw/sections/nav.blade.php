{{--
  Left menu of a settings-style panel (Customer and System pages). Needs:
    $sectionTabs  [key => [label, icon, count or null, description]]
    $openTab      the key shown on load
    $sectionsPath the page's path (links are path?tab=key; the first key has no ?tab)
  Each item is a real link, so it works without JavaScript; partials.tw.sections.script
  switches sections in place. Pair with <div id="panel-KEY" role="tabpanel"> elements.
--}}
@php $firstTab = array_key_first($sectionTabs); @endphp
<nav role="tablist" aria-orientation="vertical" aria-label="Sections"
     class="grid grid-cols-2 gap-1 border-b border-base-300 p-3 sm:grid-cols-3 md:flex md:flex-col md:border-b-0 md:border-r">
  @foreach ($sectionTabs as $tabKey => $tab)
    <a href="{{ $sectionsPath }}{{ $tabKey === $firstTab ? '' : '?tab=' . $tabKey }}" role="tab" data-tab="{{ $tabKey }}"
       id="tab-{{ $tabKey }}" aria-controls="panel-{{ $tabKey }}" aria-selected="{{ $openTab === $tabKey ? 'true' : 'false' }}"
       class="flex items-center gap-3 whitespace-nowrap rounded-field px-3 py-2 text-sm text-base-content/70 hover:bg-base-200/60 hover:text-base-content aria-selected:bg-base-200 aria-selected:font-medium aria-selected:text-base-content">
      @include('partials.icon', ['name' => $tab[1]])
      <span class="flex-1">{{ $tab[0] }}</span>
      @if ($tab[2] !== null)
        <span class="num text-xs text-base-content/60">{{ $tab[2] }}</span>
      @endif
    </a>
  @endforeach
</nav>
