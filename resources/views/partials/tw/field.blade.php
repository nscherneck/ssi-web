{{--
  Labelled form input. Needs: $label, $name. Optional: $value, $type (default text),
  $required, $placeholder, $attrs (extra attributes as a string, e.g. 'step="any"').
--}}
<label class="flex flex-col gap-1">
  <span class="text-sm font-medium">{{ $label }}@if (!empty($required))<span class="text-error"> *</span>@endif</span>
  <input type="{{ isset($type) ? $type : 'text' }}" name="{{ $name }}" value="{{ isset($value) ? $value : '' }}"
         class="input w-full" @if (!empty($required)) required @endif
         @if (!empty($placeholder)) placeholder="{{ $placeholder }}" @endif
         {!! isset($attrs) ? $attrs : '' !!}>
  @if (isset($errors) && $errors->has($name))
    <span class="text-xs text-error">{{ $errors->first($name) }}</span>
  @endif
</label>
