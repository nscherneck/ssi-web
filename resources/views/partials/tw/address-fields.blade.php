{{-- Address 1 / Address 2 / City / State / Zip Code inputs for a form grid of 2 columns.
     Needs $addressModel (the record, may be new) and $states. --}}
@php $addrOld = function ($field) use ($addressModel) { return old($field, $addressModel->$field); }; @endphp
@include('partials.tw.field', ['label' => 'Address 1', 'name' => 'address1', 'value' => $addrOld('address1'), 'attrs' => 'autocomplete="off"'])
@include('partials.tw.field', ['label' => 'Address 2', 'name' => 'address2', 'value' => $addrOld('address2'), 'attrs' => 'autocomplete="off"'])
@include('partials.tw.field', ['label' => 'City', 'name' => 'city', 'value' => $addrOld('city'), 'attrs' => 'autocomplete="off"'])
<div class="grid grid-cols-2 gap-4">
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">State</span>
    <select name="state_id" class="select w-full">
      <option value="">None</option>
      @foreach ($states as $addrState)
        <option value="{{ $addrState->id }}" @selected((string) $addrOld('state_id') === (string) $addrState->id)>{{ $addrState->state }}</option>
      @endforeach
    </select>
    @error('state_id')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
  @include('partials.tw.field', ['label' => 'Zip Code', 'name' => 'zip', 'value' => $addrOld('zip'), 'attrs' => 'autocomplete="off"'])
</div>
