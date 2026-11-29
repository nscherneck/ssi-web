@component('ui.modal', ['id' => 'updateComponentModal', 'title' => 'Edit Component', 'wide' => true])
  <form action="/component/{{ $component->id }}" method="POST" class="form-grid">
    {{ csrf_field() }}
    {{ method_field('PUT') }}
    @include('partials.tw.modals.component_form_fields', ['component' => $component])
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Save</button>
    </div>
  </form>
@endcomponent
