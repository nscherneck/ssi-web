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

{{-- Upload errors after a redirect back (a photo or file that was too big or couldn't be read).
     Upload forms are in dialogs, so their errors show here; other forms show theirs by each field. --}}
@if (isset($errors) && $errors->hasAny(['image', 'document']))
  <div role="alert" class="alert alert-soft alert-error" data-flash>
    <span>
      <strong>Sorry!</strong>
      {{ implode(' ', array_merge($errors->get('image'), $errors->get('document'))) }}
    </span>
    <button type="button" class="btn btn-ghost btn-sm btn-square" data-flash-close aria-label="Close">
      @include('partials.icon', ['name' => 'remove'])
    </button>
  </div>
@endif
