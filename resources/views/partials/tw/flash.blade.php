@if (session()->has('flash_message'))
  @php
    $flashLevel = strtolower(session('flash_message_level'));
    $flashClass = [
      'success' => 'alert-success', 'info' => 'alert-info', 'warning' => 'alert-warning', 'danger' => 'alert-error',
    ];
    $flashClass = isset($flashClass[$flashLevel]) ? $flashClass[$flashLevel] : 'alert-info';
  @endphp
  <div role="alert" class="alert alert-soft {{ $flashClass }}" data-flash>
    <span>
      <strong>{{ session('flash_message') }}</strong>
      {{ session('flash_secondary_message') }}
    </span>
    <button type="button" class="btn btn-ghost btn-sm btn-square" data-flash-close aria-label="Close">
      @include('partials.icon', ['name' => 'remove'])
    </button>
  </div>
@endif
