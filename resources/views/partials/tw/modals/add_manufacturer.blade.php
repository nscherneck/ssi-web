@component('ui.modal', ['id' => 'addManufacturerModal', 'title' => 'Add Manufacturer', 'wide' => true])
  <form action="/manufacturers" method="POST" class="form-grid">
    {{ csrf_field() }}
    @include('partials.tw.modals.manufacturer_form_fields')
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Add Manufacturer</button>
    </div>
  </form>
@endcomponent
