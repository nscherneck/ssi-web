{{-- Fields for creating / editing a work order. Needs $workOrder, $customers, $customerId,
     $sitesJson ([id, customer_id, name]), $systemsJson ([id, site_id, name]).
     The Site list follows the Customer, and the System list follows the Site. --}}
@php
  $woOld = function ($field) use ($workOrder) { return old($field, $workOrder->$field); };
  $woChecked = function ($field) use ($workOrder) {
      return old('_token') ? (bool) old($field) : (bool) $workOrder->$field;
  };
@endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Customer<span class="text-error"> *</span></span>
    <select id="wo-customer" class="select w-full" required>
      <option value="">Choose a customer</option>
      @foreach ($customers as $woCustomer)
        <option value="{{ $woCustomer->id }}" @selected((string) old('customer_id', $customerId) === (string) $woCustomer->id)>{{ $woCustomer->name }}</option>
      @endforeach
    </select>
    <input type="hidden" name="customer_id" id="wo-customer-old" value="{{ old('customer_id', $customerId) }}">
  </label>
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Site<span class="text-error"> *</span></span>
    <select name="site_id" id="wo-site" class="select w-full" required data-value="{{ $woOld('site_id') }}">
      <option value="">Choose a customer first</option>
    </select>
    @error('site_id')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">System <span class="font-normal text-base-content/60">(optional)</span></span>
    <select name="system_id" id="wo-system" class="select w-full" data-value="{{ $woOld('system_id') }}">
      <option value="">None</option>
    </select>
    @error('system_id')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>

  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Category<span class="text-error"> *</span></span>
    <select name="category" class="select w-full" required>
      <option value="">Choose a category</option>
      @foreach (\App\WorkOrder::CATEGORIES as $woCategory)
        <option value="{{ $woCategory }}" @selected($woOld('category') === $woCategory)>{{ $woCategory }}</option>
      @endforeach
    </select>
    @error('category')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Status<span class="text-error"> *</span></span>
    <select name="status" class="select w-full" required>
      @foreach (\App\WorkOrder::STATUSES as $woStatus)
        <option value="{{ $woStatus }}" @selected(($woOld('status') ?: 'Open') === $woStatus)>{{ $woStatus }}</option>
      @endforeach
    </select>
    @error('status')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
  @include('partials.tw.field', ['label' => 'Customer Order (PO)', 'name' => 'customer_order', 'value' => $woOld('customer_order')])

  <div class="flex flex-wrap items-center gap-x-6 gap-y-2 sm:col-span-3">
    @foreach (['warranty' => 'Warranty', 'billed' => 'Billed', 'paid' => 'Paid'] as $woFlag => $woFlagLabel)
      <label class="flex cursor-pointer items-center gap-2">
        <input type="checkbox" name="{{ $woFlag }}" value="1" class="checkbox checkbox-sm" @checked($woChecked($woFlag))>
        <span class="text-sm font-medium">{{ $woFlagLabel }}</span>
      </label>
    @endforeach
  </div>

  @foreach ([['scope', 'Scope', true, 4], ['diagnosis', 'Diagnosis', false, 4], ['work_performed', 'Work Performed', false, 5]] as $woText)
    <label class="flex flex-col gap-1 sm:col-span-3">
      <span class="text-sm font-medium">{{ $woText[1] }}@if ($woText[2])<span class="text-error"> *</span>@endif</span>
      <textarea name="{{ $woText[0] }}" rows="{{ $woText[3] }}" class="textarea w-full" @if ($woText[2]) required @endif>{{ $woOld($woText[0]) }}</textarea>
      @include('partials.tw.markdown-hint')
      @error($woText[0])<span class="text-xs text-error">{{ $message }}</span>@enderror
    </label>
  @endforeach
</div>

<script>
(function () {
  var sites = @json($sitesJson);
  var systems = @json($systemsJson);
  var customer = document.getElementById('wo-customer');
  var customerOld = document.getElementById('wo-customer-old');
  var site = document.getElementById('wo-site');
  var system = document.getElementById('wo-system');

  function fill(select, rows, parentId, empty, keep) {
    select.innerHTML = '';
    var first = document.createElement('option');
    first.value = '';
    first.textContent = empty;
    select.appendChild(first);
    rows.forEach(function (r) {
      if (String(r[1]) !== String(parentId)) { return; }
      var o = document.createElement('option');
      o.value = r[0];
      o.textContent = r[2];
      if (String(r[0]) === String(keep)) { o.selected = true; }
      select.appendChild(o);
    });
  }

  function onSite(keep) {
    fill(system, systems, site.value, site.value ? 'None' : 'None (choose a site first)', keep);
  }

  function onCustomer(keepSite, keepSystem) {
    customerOld.value = customer.value;
    fill(site, sites, customer.value, customer.value ? 'Choose a site' : 'Choose a customer first', keepSite);
    // One site: pick it.
    if (!site.value && site.options.length === 2) { site.selectedIndex = 1; }
    onSite(keepSystem);
  }

  customer.addEventListener('change', function () { onCustomer('', ''); });
  site.addEventListener('change', function () { onSite(''); });
  onCustomer(site.getAttribute('data-value'), system.getAttribute('data-value'));
})();
</script>
