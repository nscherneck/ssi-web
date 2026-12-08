{{-- Fields for creating / editing a job. Needs $job, $customers, $customerId, $contractors, $categories,
     $categoryIds, $sitesJson ([id, customer_id, name]), $systemsJson ([id, site_id, name]).
     The Site list follows the Customer, and the System list follows the Site. --}}
@php
  $jbOld = function ($field) use ($job) { return old($field, $job->$field); };
  $jbChecked = old('_token') ? array_map('strval', (array) old('categories', [])) : array_map('strval', $categoryIds);
@endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
  @include('partials.tw.field', ['label' => 'Job Number', 'name' => 'job_number', 'value' => $jbOld('job_number'), 'required' => true, 'attrs' => 'autocomplete="off" maxlength="50"'])
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Contractor <span class="font-normal text-base-content/60">(optional)</span></span>
    <select name="contractor_id" class="select w-full">
      <option value="">None</option>
      @foreach ($contractors as $jbContractor)
        <option value="{{ $jbContractor->id }}" @selected((string) $jbOld('contractor_id') === (string) $jbContractor->id)>{{ $jbContractor->name }}</option>
      @endforeach
    </select>
    @error('contractor_id')<span class="text-xs text-error">{{ $message }}</span>@enderror
    @if ($contractors->isEmpty())
      <span class="text-xs text-base-content/60">No contractors yet. <a href="/contractors/create" class="ssi-link">Add one</a> if this job needs one.</span>
    @endif
  </label>
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Status<span class="text-error"> *</span></span>
    <select name="status" class="select w-full" required>
      @foreach (\App\JobStatus::names() as $jbStatus)
        <option value="{{ $jbStatus }}" @selected(($jbOld('status') ?: \App\JobStatus::defaultName()) === $jbStatus)>{{ $jbStatus }}</option>
      @endforeach
      @if ($jbOld('status') && ! in_array($jbOld('status'), \App\JobStatus::names(), true))
        <option value="{{ $jbOld('status') }}" selected disabled>{{ $jbOld('status') }} (no longer a status)</option>
      @endif
    </select>
    @error('status')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>

  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Customer<span class="text-error"> *</span></span>
    <select id="job-customer" class="select w-full" required>
      <option value="">Choose a customer</option>
      @foreach ($customers as $jbCustomer)
        <option value="{{ $jbCustomer->id }}" @selected((string) old('customer_id', $customerId) === (string) $jbCustomer->id)>{{ $jbCustomer->name }}</option>
      @endforeach
    </select>
    <input type="hidden" name="customer_id" id="job-customer-old" value="{{ old('customer_id', $customerId) }}">
  </label>
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">Site<span class="text-error"> *</span></span>
    <select name="site_id" id="job-site" class="select w-full" required data-value="{{ $jbOld('site_id') }}">
      <option value="">Choose a customer first</option>
    </select>
    @error('site_id')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
  <label class="flex flex-col gap-1">
    <span class="text-sm font-medium">System <span class="font-normal text-base-content/60">(optional)</span></span>
    <select name="system_id" id="job-system" class="select w-full" data-value="{{ $jbOld('system_id') }}">
      <option value="">None</option>
    </select>
    @error('system_id')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>

  @php $jbDesign = old('_token') ? (bool) old('design_work') : (bool) $job->design_work; @endphp
  <div class="flex flex-col justify-end gap-1">
    <label class="flex min-h-10 cursor-pointer items-center gap-2">
      <input type="checkbox" name="design_work" id="job-design-work" value="1" class="checkbox checkbox-sm" @checked($jbDesign)>
      <span class="text-sm font-medium">Design Work</span>
    </label>
  </div>
  @foreach (\App\JobTrackingStatus::KINDS as $jbKind => $jbKindInfo)
    <label class="flex flex-col gap-1" @if ($jbKind === 'design') id="job-design-status" @if (! $jbDesign) hidden @endif @endif>
      <span class="text-sm font-medium">{{ $jbKindInfo[1] }}</span>
      <select name="{{ $jbKindInfo[2] }}" class="select w-full">
        <option value="">Not set</option>
        @foreach ($trackingStatuses[$jbKind] as $jbTracking)
          <option value="{{ $jbTracking->id }}" @selected((string) $jbOld($jbKindInfo[2]) === (string) $jbTracking->id)>{{ $jbTracking->name }}</option>
        @endforeach
      </select>
      @error($jbKindInfo[2])<span class="text-xs text-error">{{ $message }}</span>@enderror
    </label>
  @endforeach

  <fieldset class="flex flex-col gap-2 sm:col-span-3">
    <legend class="mb-1 text-sm font-medium">Categories</legend>
    @if ($categories->count())
      <div class="flex flex-wrap gap-x-6 gap-y-2">
        @foreach ($categories as $jbCategory)
          <label class="flex cursor-pointer items-center gap-2">
            <input type="checkbox" name="categories[]" value="{{ $jbCategory->id }}" class="checkbox checkbox-sm" @checked(in_array((string) $jbCategory->id, $jbChecked, true))>
            <span class="text-sm">{{ $jbCategory->name }}</span>
          </label>
        @endforeach
      </div>
    @else
      <p class="text-xs text-base-content/60">
        No job categories yet.
        @can('Admin Dashboard') <a href="/admin/jobcategories" class="ssi-link">Add them in Admin</a>. @endcan
      </p>
    @endif
    @error('categories')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </fieldset>

  <label class="flex flex-col gap-1 sm:col-span-3">
    <span class="text-sm font-medium">Scope</span>
    <textarea name="scope" rows="5" class="textarea w-full">{{ $jbOld('scope') }}</textarea>
    @include('partials.tw.markdown-hint')
    @error('scope')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
</div>

<script>
(function () {
  var sites = @json($sitesJson);
  var systems = @json($systemsJson);
  var customer = document.getElementById('job-customer');
  var customerOld = document.getElementById('job-customer-old');
  var site = document.getElementById('job-site');
  var system = document.getElementById('job-system');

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
    if (!site.value && site.options.length === 2) { site.selectedIndex = 1; }
    onSite(keepSystem);
  }

  var designWork = document.getElementById('job-design-work');
  var designStatus = document.getElementById('job-design-status');
  designWork.addEventListener('change', function () {
    designStatus.hidden = !designWork.checked;
    if (!designWork.checked) { designStatus.querySelector('select').value = ''; }
  });

  customer.addEventListener('change', function () { onCustomer('', ''); });
  site.addEventListener('change', function () { onSite(''); });
  onCustomer(site.getAttribute('data-value'), system.getAttribute('data-value'));
})();
</script>
