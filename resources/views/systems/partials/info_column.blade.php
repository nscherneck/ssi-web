{{-- Next test due, System Info and Notes: the narrow column of the System page. --}}
@if ($system->next_test_date)
  <section class="rounded-box border border-warning/40 bg-warning/10 p-4">
    <div class="text-xs font-semibold uppercase tracking-wider text-warning">Next test due</div>
    <div class="mt-1 text-xl font-semibold">{{ $system->next_test_date->format('F Y') }}</div>
    @can('Edit System')
      <div class="mt-3 flex gap-2">
        <button type="button" class="btn btn-xs" data-toggle="modal" data-target="#updateNextTestDateModal">
          @include('partials.icon', ['name' => 'edit', 'iconSize' => 13]) Change
        </button>
        <button type="button" class="btn btn-xs" data-toggle="modal" data-target="#nullifyNextTestDateModal">
          @include('partials.icon', ['name' => 'trash', 'iconSize' => 13]) Clear
        </button>
      </div>
    @endcan
  </section>
@endif

@component('ui.card', ['title' => 'System Info', 'icon' => 'tag'])
  <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
    <dt class="text-base-content/60">Type</dt><dd>{{ $system->systemType->type }}</dd>
    <dt class="text-base-content/60">Installed</dt><dd>{{ $system->install_date->format('F j, Y') }}</dd>
    <dt class="text-base-content/60">Status</dt>
    <dd>
      @if ($system->is_active)
        <span class="badge badge-soft badge-success badge-sm">Active</span>
      @else
        <span class="badge badge-ghost badge-sm">Inactive</span>
      @endif
    </dd>
    <dt class="text-base-content/60">Installed by SSI</dt><dd>{{ $system->ssi_install == 1 ? 'Yes' : 'No' }}</dd>
    <dt class="text-base-content/60">Tested by SSI</dt><dd>{{ $system->ssi_test_acct == 1 ? 'Yes' : 'No' }}</dd>
  </dl>
  <div class="mt-3 border-t border-base-300 pt-3">@include('partials.tw.meta', ['model' => $system])</div>
@endcomponent

@include('partials.tw.notes', ['model' => $system])
