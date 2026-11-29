{{-- One-textarea add dialog (deficiency, note). Needs: $id, $title, $action, $name, $label. --}}
@component('components.tw.modal', ['id' => $id, 'title' => $title])
  <form action="{{ $action }}" method="POST" class="flex flex-col gap-3">
    {{ csrf_field() }}
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">{{ $label }}<span class="text-error"> *</span></span>
      <textarea name="{{ $name }}" rows="4" class="textarea w-full" required></textarea>
    </label>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Add</button>
    </div>
  </form>
@endcomponent
