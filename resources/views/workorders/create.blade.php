@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | New Work Order')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'New Work Order',
    'icon' => 'clipboard',
    'crumbs' => ['Work Orders' => '/workorders', 'New' => null],
  ])
  @endcomponent

  <div class="mx-auto w-full max-w-3xl">
    @component('ui.card')
      <form action="/workorders" method="POST" class="form-grid">
        {{ csrf_field() }}
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Customer</span>
          <select class="select w-full" id="customers" name="customer_id" required>
            <option value="" disabled selected>Select a customer</option>
            @foreach ($customers as $customer)
              <option value="{{ $customer->id }}">{{ $customer->name }}</option>
            @endforeach
          </select>
        </label>
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Site</span>
          <select class="select w-full" id="sites" name="site_id" required>
            <option value="" disabled selected>Pick a customer first</option>
          </select>
        </label>
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Assigned technician</span>
          <select class="select w-full" name="assigned_to">
            <option value="" disabled selected>Select a technician</option>
            @foreach ($technicians as $tech)
              <option value="{{ $tech->id }}">{{ $tech->full_name }}</option>
            @endforeach
          </select>
        </label>
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">Type</span>
          <select class="select w-full" name="type_id">
            <option value="" disabled selected>Select a type</option>
            @foreach ($workOrderTypes as $woType)
              <option value="{{ $woType->id }}">{{ $woType->name }}</option>
            @endforeach
          </select>
        </label>
        <div class="full">@include('partials.tw.field', ['label' => 'Title', 'name' => 'title'])</div>
        @include('partials.tw.field', ['label' => 'Customer PO or reference', 'name' => 'customer_purchase_order'])
        @include('partials.tw.field', ['label' => 'Point of contact', 'name' => 'point_of_contact', 'placeholder' => 'Rick Myers, (503) 555-5555'])
        <label class="full flex flex-col gap-1">
          <span class="text-sm font-medium">Scope of work</span>
          <textarea class="textarea w-full" name="scope_of_work" rows="6"></textarea>
        </label>
        <div class="full flex justify-end">
          <button type="submit" class="btn btn-primary">Create Work Order</button>
        </div>
      </form>
    @endcomponent
  </div>
</main>
@endsection

@push('scripts')
<script>
(function () {
  var customers = document.getElementById('customers');
  var sites = document.getElementById('sites');
  customers.addEventListener('change', function () {
    var body = new URLSearchParams({ customer_id: customers.value, _token: '{{ csrf_token() }}' });
    sites.innerHTML = '<option value="" disabled selected>Loading sites…</option>';
    fetch('/get_sites', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        sites.innerHTML = '<option value="" disabled selected>Select a site</option>';
        data.forEach(function (s) { sites.add(new Option(s.name, s.id)); });
      })
      .catch(function () { sites.innerHTML = '<option value="" disabled selected>Could not load sites</option>'; });
  });
})();
</script>
@endpush
