@component('components.tw.modal', ['id' => 'addSiteModal', 'title' => 'Add Site', 'wide' => true])
  <form action="/customers/{{ $customer->id }}/sites" method="POST" class="form-grid">
    {{ csrf_field() }}
    @include('partials.tw.modals.site_form_fields')
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Create Site</button>
    </div>
  </form>
@endcomponent
