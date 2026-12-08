@component('ui.modal', ['id' => 'updateSystemModal', 'title' => 'Edit System'])
  <form action="/systems/{{ $system->id }}" method="POST" class="flex flex-col gap-3">
    {{ csrf_field() }}
    {{ method_field('PUT') }}
    @include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'value' => $system->name])
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Type</span>
      <select name="system_type_id" class="select w-full">
        @foreach ($systemTypes as $systemType)
          <option value="{{ $systemType->id }}" @if ($systemType->id == $system->system_type_id) selected @endif>{{ $systemType->type }}</option>
        @endforeach
      </select>
    </label>
    @include('partials.tw.field', ['label' => 'Installation Date', 'name' => 'install_date', 'type' => 'date', 'value' => $system->install_date->format('Y-m-d')])
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Notes</span>
      <textarea name="notes" rows="5" class="textarea w-full">{{ $system->notes }}</textarea>
      @include('partials.tw.markdown-hint')
    </label>
    <div class="flex flex-wrap gap-x-6 gap-y-2 text-sm">
      <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" class="checkbox checkbox-sm" @if ($system->is_active) checked @endif> Active</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="ssi_test_acct" value="1" class="checkbox checkbox-sm" @if ($system->ssi_test_acct) checked @endif> Tests by SSI</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="ssi_install" value="1" class="checkbox checkbox-sm" @if ($system->ssi_install) checked @endif> Installed by SSI</label>
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Save</button>
    </div>
  </form>
@endcomponent
