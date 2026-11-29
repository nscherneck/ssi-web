@component('ui.modal', ['id' => 'updateManufacturerModal', 'title' => 'Edit Manufacturer', 'wide' => true])
  <form action="/manufacturers/{{ $manufacturer->id }}" method="POST" class="form-grid">
    {{ csrf_field() }}
    {{ method_field('PUT') }}
    @include('partials.tw.modals.manufacturer_form_fields', ['manufacturer' => $manufacturer])
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Save</button>
    </div>
  </form>
@endcomponent
