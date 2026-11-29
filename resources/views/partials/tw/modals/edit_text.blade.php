{{-- One-textarea edit dialog (photo caption, document description). Needs: $id, $title,
     $action, $name, $label, $value. Sends PUT. --}}
@component('components.tw.modal', ['id' => $id, 'title' => $title])
  <form action="{{ $action }}" method="POST" class="flex flex-col gap-3">
    {{ csrf_field() }}
    {{ method_field('PUT') }}
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">{{ $label }}</span>
      <textarea name="{{ $name }}" rows="3" class="textarea w-full">{{ $value }}</textarea>
    </label>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Save</button>
    </div>
  </form>
@endcomponent
