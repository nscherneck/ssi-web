{{-- Manufacturer fields shared by Add and Edit Manufacturer. Optional: $manufacturer (editing). --}}
@php $m = isset($manufacturer) ? $manufacturer : null; @endphp
<div class="full">@include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'required' => true, 'value' => $m ? $m->name : ''])</div>
<div class="full">@include('partials.tw.field', ['label' => 'Address', 'name' => 'address1', 'required' => ! $m, 'value' => $m ? $m->address1 : ''])</div>
@include('partials.tw.field', ['label' => 'Address Line 2', 'name' => 'address2', 'value' => $m ? $m->address2 : ''])
@include('partials.tw.field', ['label' => 'City', 'name' => 'city', 'required' => ! $m, 'value' => $m ? $m->city : ''])
<label class="flex flex-col gap-1">
  <span class="text-sm font-medium">State @if (! $m)<span class="text-error">*</span>@endif</span>
  <select @if (! $m) required @endif name="state_id" class="select w-full">
    @if (! $m || ! $m->state_id) <option value="" disabled selected>Select a state</option> @endif
    @foreach ($states as $state)
      <option value="{{ $state->id }}" @if ($m && $state->id == $m->state_id) selected @endif>{{ $state->state }}</option>
    @endforeach
  </select>
</label>
@include('partials.tw.field', ['label' => 'Zip Code', 'name' => 'zip', 'required' => ! $m, 'value' => $m ? $m->zip : ''])
@include('partials.tw.field', ['label' => 'Phone', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $m ? $m->phone : ''])
@include('partials.tw.field', ['label' => 'Fax', 'name' => 'fax', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $m ? $m->fax : ''])
<div class="full">@include('partials.tw.field', ['label' => 'Website', 'name' => 'web', 'type' => 'url', 'placeholder' => 'https://www.manufacturer.com', 'value' => $m ? $m->web : ''])</div>
<div class="full">@include('partials.tw.field', ['label' => 'Distributor Website', 'name' => 'distributor_login', 'type' => 'url', 'placeholder' => 'https://distributor-extranet.com', 'value' => $m ? $m->distributor_login : ''])</div>
<div class="full">@include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'value' => $m ? $m->email : ''])</div>
<label class="full flex flex-col gap-1">
  <span class="text-sm font-medium">Notes</span>
  <textarea name="notes" rows="4" class="textarea w-full">{{ $m ? $m->notes : '' }}</textarea>
  @include('partials.tw.markdown-hint')
</label>
