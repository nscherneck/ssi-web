@component('ui.modal', ['id' => 'addSystemModal', 'title' => 'Add System'])
  <form action="/sites/{{ $site->id }}/systems" method="POST" class="flex flex-col gap-3">
    {{ csrf_field() }}
    @include('partials.tw.field', ['label' => 'System Name', 'name' => 'name', 'required' => true])
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">System Type<span class="text-error"> *</span></span>
      <select name="system_type_id" class="select w-full" required>
        <option value="" disabled selected>Select system type</option>
        @foreach ($systemTypes as $systemType)
          <option value="{{ $systemType->id }}">{{ $systemType->type }}</option>
        @endforeach
      </select>
    </label>
    @include('partials.tw.field', ['label' => 'Installation Date', 'name' => 'install_date', 'type' => 'date', 'value' => '2000-01-01'])
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Notes</span>
      <textarea name="notes" rows="4" class="textarea w-full"></textarea>
      @include('partials.tw.markdown-hint')
    </label>
    <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
      <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="checkbox checkbox-sm" checked> Active</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="ssi_test_acct" value="1" class="checkbox checkbox-sm" checked> Tests by SSI</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="ssi_install" value="1" class="checkbox checkbox-sm"> Installed by SSI</label>
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Create System</button>
    </div>
  </form>
@endcomponent
