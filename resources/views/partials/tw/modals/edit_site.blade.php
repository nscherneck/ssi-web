@component('components.tw.modal', ['id' => 'updateSiteModal', 'title' => 'Edit Site', 'wide' => true])
  <form action="/sites/{{ $site->id }}" method="POST" class="form-grid">
    {{ csrf_field() }}
    {{ method_field('PUT') }}
    @include('partials.tw.modals.site_form_fields', ['site' => $site])
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Save</button>
    </div>
  </form>
@endcomponent
