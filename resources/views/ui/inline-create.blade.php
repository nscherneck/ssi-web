{{-- One-field "create" form used on the admin list pages. Needs: $action, $name, $placeholder.
     Optional: $button (default "Create"). --}}
<form method="POST" action="{{ $action }}" class="flex flex-col gap-2 sm:flex-row sm:items-start">
  {{ csrf_field() }}
  <div class="flex-1 sm:max-w-sm">
    <input type="text" name="{{ $name }}" class="input w-full {{ $errors->has($name) ? 'input-error' : '' }}"
           placeholder="{{ $placeholder }}" autocomplete="off" value="{{ old($name) }}" required>
    @if ($errors->has($name))
      <p class="mt-1 text-xs text-error">{{ $errors->first($name) }}</p>
    @endif
  </div>
  <button type="submit" class="btn btn-primary">@include('partials.icon', ['name' => 'plus']) {{ isset($button) ? $button : 'Create' }}</button>
</form>
