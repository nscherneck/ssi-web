{{-- Attach a component to $system. Picking a manufacturer loads its models from
     POST /update_component_form (no CSRF check on that route) and shows the model's description. --}}
@component('components.tw.modal', ['id' => 'attachComponentModal', 'title' => 'Attach Component'])
  <form action="/systems/{{ $system->id }}/component/attach" method="POST" class="flex flex-col gap-3">
    {{ csrf_field() }}
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Manufacturer<span class="text-error"> *</span></span>
      <select name="manufacturer_id" id="attach-manufacturer" class="select w-full" required>
        <option value="" disabled selected>Choose a manufacturer</option>
        @foreach ($manufacturers as $manufacturer)
          <option value="{{ $manufacturer->id }}">{{ $manufacturer->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Model<span class="text-error"> *</span></span>
      <select id="attach-model" name="component_id" class="select w-full" required disabled>
        <option value="">Choose a manufacturer first</option>
      </select>
    </label>
    <p id="attach-description" class="min-h-5 text-sm text-base-content/60"></p>
    <div class="grid grid-cols-[6rem_1fr] gap-3">
      @include('partials.tw.field', ['label' => 'Quantity', 'name' => 'quantity', 'required' => true, 'attrs' => 'inputmode="numeric"'])
      @include('partials.tw.field', ['label' => 'Note', 'name' => 'name', 'placeholder' => 'e.g. 2nd floor'])
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Attach</button>
    </div>
  </form>
@endcomponent

@push('scripts')
<script>
  (function () {
    var manufacturer = document.getElementById('attach-manufacturer');
    var model = document.getElementById('attach-model');
    var description = document.getElementById('attach-description');
    var descriptions = {};

    manufacturer.addEventListener('change', function () {
      model.disabled = true;
      model.innerHTML = '<option value="">Loading…</option>';
      description.textContent = '';
      var body = new FormData();
      body.append('manufacturer_id', manufacturer.value);
      fetch('/update_component_form', { method: 'POST', body: body, credentials: 'same-origin',
                                        headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          model.innerHTML = '';
          descriptions = {};
          data.forEach(function (c) {
            model.appendChild(new Option(c.model, c.id));
            descriptions[c.id] = c.description || '';
          });
          if (!data.length) { model.innerHTML = '<option value="">No models for this manufacturer</option>'; }
          model.disabled = !data.length;
          description.textContent = data.length ? descriptions[model.value] : '';
        })
        .catch(function () {
          model.innerHTML = '<option value="">Could not load models. Try again.</option>';
        });
    });
    model.addEventListener('change', function () { description.textContent = descriptions[model.value] || ''; });
  })();
</script>
@endpush
