{{-- New Component dialog on the manufacturer page. Opens by itself after a failed submit. --}}
@component('ui.modal', ['id' => 'createComponentModal', 'title' => 'New ' . $manufacturer->name . ' Component', 'wide' => true])
  <form action="/manufacturers/{{ $manufacturer->id }}/component" method="POST" class="form-grid">
    {{ csrf_field() }}
    @include('partials.tw.modals.component_form_fields')
    @if (count($errors))
      <div class="full alert alert-error alert-soft text-sm">
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @endif
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Create</button>
    </div>
  </form>
@endcomponent
@if (count($errors))
  @push('scripts')
    <script>document.getElementById('createComponentModal').showModal();</script>
  @endpush
@endif
