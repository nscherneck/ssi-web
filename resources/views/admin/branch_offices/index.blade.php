@extends('admin.home')

@section('admin-title')
  Branch Offices
@endsection

@section('admin-content')
  @component('ui.card', ['flush' => true])
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr><th>Office</th><th>Address</th><th>Phone</th><th>Fax</th><th class="text-right">Lat / Lon</th></tr>
        </thead>
        <tbody>
          @foreach ($branchoffices as $office)
            <tr class="hover:bg-base-200/60">
              <td class="whitespace-nowrap font-medium">{{ $office->name }}</td>
              <td class="min-w-56">
                {{ $office->address1 }}@if ($office->address2), {{ $office->address2 }}@endif<br>
                <span class="text-base-content/70">{{ $office->city }}, {{ $office->state ? $office->state->state : '' }} {{ $office->zip }}</span>
              </td>
              <td class="whitespace-nowrap">{{ $office->phone }}</td>
              <td class="whitespace-nowrap">{{ $office->fax }}</td>
              <td class="num whitespace-nowrap text-right text-xs text-base-content/70">{{ $office->latitude }}<br>{{ $office->longitude }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endcomponent

  @component('ui.card', ['title' => 'Add branch office', 'icon' => 'plus'])
    <form method="POST" action="/admin/branchoffices" class="form-grid">
      {{ csrf_field() }}
      <div class="full">@include('partials.tw.field', ['label' => 'Office Name', 'name' => 'name', 'value' => old('name'), 'required' => true, 'attrs' => 'autocomplete="off"'])</div>
      @include('partials.tw.field', ['label' => 'Address', 'name' => 'address1', 'value' => old('address1'), 'placeholder' => '12345 Main Street', 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Address Line 2', 'name' => 'address2', 'value' => old('address2'), 'placeholder' => 'Suite A', 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'City', 'name' => 'city', 'value' => old('city'), 'attrs' => 'autocomplete="off"'])
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">State</span>
        <select class="select w-full" name="state">
          @foreach ($states as $state)
            <option value="{{ $state->id }}" @if (old('state') == $state->id) selected @endif>{{ $state->state }}</option>
          @endforeach
        </select>
      </label>
      @include('partials.tw.field', ['label' => 'Zip Code', 'name' => 'zip', 'value' => old('zip'), 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Phone', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => old('phone'), 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Fax', 'name' => 'fax', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => old('fax'), 'attrs' => 'autocomplete="off"'])
      <div></div>
      @include('partials.tw.field', ['label' => 'Latitude', 'name' => 'latitude', 'value' => old('latitude'), 'required' => true, 'placeholder' => '45.123456', 'attrs' => 'inputmode="decimal" autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Longitude', 'name' => 'longitude', 'value' => old('longitude'), 'required' => true, 'placeholder' => '-125.123456', 'attrs' => 'inputmode="decimal" autocomplete="off"'])
      <div class="full flex justify-end"><button type="submit" class="btn btn-primary">Add Branch Office</button></div>
    </form>
  @endcomponent
@endsection
