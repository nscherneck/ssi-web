{{-- Top bar for Tailwind pages. On phones the main links move to a bottom bar (dock). --}}
@php
  $navMenus = [
    'Main' => [
      ['Work Orders', '/workorders', 'clipboard'],
      ['Jobs', '/jobs', 'job'],
      ['Customers', '/customers', 'customer'],
      ['Sites', '/sites', 'site'],
      ['Systems', '/systems', 'system'],
    ],
    'Service' => [
      ['Service Home', '/service/home', null],
      ['Service Metrics', '/service/metrics', null],
      ['ITM', '/tests', 'check-circle', 'Inspection, Tests & Maintenance'],
      ['New Work Order', '/workorders/create', 'plus'],
    ],
    'Components' => [
      ['Manufacturer Lookup', '/manufacturers', 'manufacturer'],
      ['Component Lookup', null, 'component'],
    ],
    'Resources' => [
      ['Contractors', '/contractors', 'contractor'],
      ['Contacts', '/contacts', 'contact'],
      ['Codes & Standards', null, null],
      ['Templates', null, null],
      ['Other Documents', null, null],
    ],
  ];
@endphp

<header class="sticky top-0 z-40 bg-neutral text-neutral-content" style="padding-top: env(safe-area-inset-top, 0px);">
  <div class="navbar mx-auto max-w-6xl min-h-14 gap-2"
       style="padding-left: max(1rem, env(safe-area-inset-left, 0px)); padding-right: max(1rem, env(safe-area-inset-right, 0px));">
    <a href="{{ url('/') }}" class="flex items-center gap-2 font-semibold tracking-tight">
      <span class="grid h-8 place-items-center rounded-md bg-white px-1.5">
        <img src="{{ versioned_asset('images/pb-mark.png') }}" alt="Pye-Barker" class="block h-5 w-auto" width="41" height="20">
      </span>
      <span class="text-[15px]">SSI-Extranet</span>
    </a>

    @if (Auth::check())
      <nav class="ml-4 hidden items-center gap-1 md:flex" aria-label="Main">
        @foreach ($navMenus as $menuName => $items)
          <details class="dropdown">
            <summary class="btn btn-ghost btn-sm font-medium text-neutral-content hover:bg-white/10">
              {{ $menuName }} @include('partials.icon', ['name' => 'caret', 'iconSize' => 14, 'iconClass' => 'opacity-60'])
            </summary>
            <ul class="menu dropdown-content z-50 mt-2 w-60 rounded-box border border-base-300 bg-base-100 p-1.5 text-base-content shadow-lg">
              @foreach ($items as $item)
                <li>
                  @if ($item[1])
                    <a href="{{ $item[1] }}">
                      @if ($item[2]) @include('partials.icon', ['name' => $item[2], 'iconClass' => 'text-info']) @endif
                      <span>{{ $item[0] }}@if (!empty($item[3])) <span class="block text-xs text-base-content/60">{{ $item[3] }}</span>@endif</span>
                    </a>
                  @else
                    <span class="pointer-events-none text-base-content/50">
                      @if ($item[2]) @include('partials.icon', ['name' => $item[2]]) @endif
                      {{ $item[0] }} <span class="badge badge-ghost badge-sm ml-auto">soon</span>
                    </span>
                  @endif
                </li>
              @endforeach
            </ul>
          </details>
        @endforeach
      </nav>

      <div class="ml-auto">
        <details class="dropdown dropdown-end">
          <summary class="btn btn-ghost gap-2 px-1.5 text-neutral-content hover:bg-white/10" aria-label="Account and theme">
            <span class="grid h-8 w-8 place-items-center rounded-full bg-white/10 text-xs font-semibold ring-1 ring-white/15">
              {{ strtoupper(substr(Auth::user()->first_name, 0, 1) . substr(Auth::user()->last_name, 0, 1)) }}
            </span>
            <span class="hidden text-sm font-medium md:inline">{{ Auth::user()->full_name }}</span>
          </summary>
          <div class="dropdown-content z-50 mt-2 w-64 rounded-box border border-base-300 bg-base-100 p-1.5 text-base-content shadow-lg">
            <div class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wider text-base-content/60">Theme</div>
            <div class="join w-full px-1.5 pb-2" role="group" aria-label="Theme">
              <button type="button" class="btn btn-sm join-item flex-1" data-set-theme="system" aria-pressed="false">
                @include('partials.icon', ['name' => 'monitor', 'iconSize' => 14]) Auto
              </button>
              <button type="button" class="btn btn-sm join-item flex-1" data-set-theme="light" aria-pressed="false">
                @include('partials.icon', ['name' => 'sun', 'iconSize' => 14]) Light
              </button>
              <button type="button" class="btn btn-sm join-item flex-1" data-set-theme="dark" aria-pressed="false">
                @include('partials.icon', ['name' => 'moon', 'iconSize' => 14]) Dark
              </button>
            </div>
            <ul class="menu w-full border-t border-base-300 p-0 pt-1.5">
              @can('Admin Dashboard')
                <li><a href="/admin">@include('partials.icon', ['name' => 'shield']) Admin Dashboard</a></li>
              @endcan
              <li><a href="{{ route('profile') }}">@include('partials.icon', ['name' => 'user']) Profile</a></li>
              <li>
                <form method="POST" action="{{ url('/logout') }}" class="contents">
                  {{ csrf_field() }}
                  <button type="submit">@include('partials.icon', ['name' => 'logout']) Logout</button>
                </form>
              </li>
            </ul>
          </div>
        </details>
      </div>
    @else
      <a href="{{ url('/login') }}" class="btn btn-ghost btn-sm ml-auto text-neutral-content">Login</a>
    @endif
  </div>
</header>

@if (Auth::check())
  {{-- Phone bottom bar. daisyUI's dock is position: fixed and pads itself for the iPhone home bar. --}}
  <nav class="dock dock-md z-40 border-t border-base-300 bg-base-100 text-base-content/70 md:hidden" aria-label="Main">
    <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'dock-active text-primary' : '' }}">
      @include('partials.icon', ['name' => 'home', 'iconSize' => 22])<span class="dock-label">Home</span>
    </a>
    <a href="/customers" class="{{ request()->is('customers*') ? 'dock-active text-primary' : '' }}">
      @include('partials.icon', ['name' => 'customer', 'iconSize' => 22])<span class="dock-label">Customers</span>
    </a>
    <a href="/sites" class="{{ request()->is('sites*') ? 'dock-active text-primary' : '' }}">
      @include('partials.icon', ['name' => 'site', 'iconSize' => 22])<span class="dock-label">Sites</span>
    </a>
    <a href="/systems" class="{{ request()->is('systems*') ? 'dock-active text-primary' : '' }}">
      @include('partials.icon', ['name' => 'system', 'iconSize' => 22])<span class="dock-label">Systems</span>
    </a>
    <button type="button" onclick="document.getElementById('more-menu').showModal()">
      @include('partials.icon', ['name' => 'menu', 'iconSize' => 22])<span class="dock-label">More</span>
    </button>
  </nav>

  <dialog id="more-menu" class="modal modal-bottom md:hidden">
    <div class="modal-box max-h-[80vh] p-3" style="padding-bottom: calc(0.75rem + env(safe-area-inset-bottom, 0px));">
      @foreach (['Main', 'Service', 'Components', 'Resources'] as $menuName)
        <div class="px-3 pb-1 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/60">{{ $menuName }}</div>
        <ul class="menu w-full p-0">
          @foreach ($navMenus[$menuName] as $item)
            <li>
              @if ($item[1])
                <a href="{{ $item[1] }}" class="py-3">
                  @if ($item[2]) @include('partials.icon', ['name' => $item[2], 'iconClass' => 'text-info']) @endif
                  <span>{{ $item[0] }}@if (!empty($item[3])) <span class="block text-xs text-base-content/60">{{ $item[3] }}</span>@endif</span>
                </a>
              @else
                <span class="pointer-events-none py-3 text-base-content/50">{{ $item[0] }} <span class="badge badge-ghost badge-sm ml-auto">soon</span></span>
              @endif
            </li>
          @endforeach
        </ul>
      @endforeach
      <form method="dialog" class="mt-3"><button class="btn btn-block">Close</button></form>
    </div>
    <form method="dialog" class="modal-backdrop"><button>close</button></form>
  </dialog>
@endif
