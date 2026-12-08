{{-- Site fields shared by Add Site and Edit Site. Optional: $site (editing). --}}
@php $s = isset($site) ? $site : null; @endphp
<div class="full">@include('partials.tw.field', ['label' => 'Site Name', 'name' => 'name', 'required' => ! $s, 'value' => $s ? $s->name : ''])</div>
<div class="full">@include('partials.tw.field', ['label' => 'Address', 'name' => 'address1', 'required' => ! $s, 'value' => $s ? $s->address1 : ''])</div>
@include('partials.tw.field', ['label' => 'Address Line 2', 'name' => 'address2', 'value' => $s ? $s->address2 : ''])
@include('partials.tw.field', ['label' => 'City', 'name' => 'city', 'required' => ! $s, 'value' => $s ? $s->city : ''])
<label class="flex flex-col gap-1">
  <span class="text-sm font-medium">State<span class="text-error"> *</span></span>
  <select required name="state_id" class="select w-full">
    @if (! $s) <option value="" disabled selected>Select a state</option> @endif
    @foreach ($states as $state)
      <option value="{{ $state->id }}" @if ($s && $state->id == $s->state_id) selected @endif>{{ $state->state }}</option>
    @endforeach
  </select>
</label>
@include('partials.tw.field', ['label' => 'Zip Code', 'name' => 'zip', 'required' => ! $s, 'value' => $s ? $s->zip : ''])
<label class="full flex flex-col gap-1">
  <span class="text-sm font-medium">Serviced From<span class="text-error"> *</span></span>
  <select required name="branch_office_id" class="select w-full">
    @if (! $s) <option value="" disabled selected>Select a branch office</option> @endif
    @foreach ($branchOffices as $branch)
      <option value="{{ $branch->id }}" @if ($s && $branch->id == $s->branch_office_id) selected @endif>{{ $branch->name }}</option>
    @endforeach
  </select>
</label>
@include('partials.tw.field', ['label' => 'Latitude', 'name' => 'lat', 'required' => ! $s, 'placeholder' => '45.0000', 'value' => $s ? $s->lat : '', 'attrs' => 'inputmode="decimal"'])
@include('partials.tw.field', ['label' => 'Longitude', 'name' => 'lon', 'required' => ! $s, 'placeholder' => '-125.0000', 'value' => $s ? $s->lon : '', 'attrs' => 'inputmode="decimal"'])
@include('partials.tw.field', ['label' => 'Phone', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $s ? $s->phone : ''])
@include('partials.tw.field', ['label' => 'Fax', 'name' => 'fax', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $s ? $s->fax : ''])
<label class="full flex flex-col gap-1">
  <span class="text-sm font-medium">Notes</span>
  <textarea name="notes" rows="5" class="textarea w-full" placeholder="Include access information, instructions, etc. here.">{{ $s ? $s->notes : '' }}</textarea>
  @include('partials.tw.markdown-hint')
</label>
