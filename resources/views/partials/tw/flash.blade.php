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

{{-- Errors after a redirect back from forms that live in dialogs (which are closed again on the
     reloaded page): a photo or file that was too big or couldn't be read, a phone number that
     isn't 10 digits, or an email address that isn't valid. Other forms show their errors by each
     field; pages with such a form pass 'fieldErrors' => true so errors aren't shown twice. --}}
@php
  $dialogErrorKeys = empty($fieldErrors)
    ? ['image', 'document', 'phone', 'fax', 'mobile_phone', 'office_phone', 'email']
    : ['image', 'document'];
@endphp
@if (isset($errors) && $errors->hasAny($dialogErrorKeys))
  <div role="alert" class="alert alert-soft alert-error" data-flash>
    <span>
      <strong>Sorry!</strong>
      {{ implode(' ', array_merge(...array_map(fn ($key) => $errors->get($key), $dialogErrorKeys))) }}
    </span>
    <button type="button" class="btn btn-ghost btn-sm btn-square" data-flash-close aria-label="Close">
      @include('partials.icon', ['name' => 'remove'])
    </button>
  </div>
@endif
