@component('ui.modal', ['id' => 'addSiteModal', 'title' => 'Add Site', 'wide' => true])
  <form action="/customers/{{ $customer->id }}/sites" method="POST" class="form-grid">
    {{ csrf_field() }}
    {{-- Pass site => null so a $site loop variable on the parent page can't prefill this form. --}}
    @include('partials.tw.modals.site_form_fields', ['site' => null])
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Create Site</button>
    </div>
  </form>
@endcomponent
