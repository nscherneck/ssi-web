{{-- File upload dialog (photo or document). Needs: $id, $title, $action, $fileName, $accept,
     $textName and $textLabel (the caption / description box). Optional: 'multiple' => true lets
     the user pick several files at once (sent as {$fileName}[]); the page script then shows
     each file with its own caption box (captions[]), and the shared box is the no-script fallback.
     Photos (accept image/*) are shrunk in the browser before upload by public/js/photo-upload.js,
     which also sends several photos one at a time with progress. --}}
@php($uploadMultiple = !empty($multiple))
@component('ui.modal', ['id' => $id, 'title' => $title])
  <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
    {{ csrf_field() }}
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">{{ $uploadMultiple ? ($accept === 'image/*' ? 'Photos' : 'Files') : 'File' }}<span class="text-error"> *</span></span>
      <input type="file" name="{{ $fileName }}{{ $uploadMultiple ? '[]' : '' }}" @if ($accept) accept="{{ $accept }}" @endif class="file-input w-full" required
             @if ($uploadMultiple) multiple data-max-files="20" @endif
             @if ($accept === 'image/*') data-shrink-photo="3000" @endif>
      @if ($uploadMultiple)
        <span class="text-xs text-base-content/60">Pick up to 20 at once.</span>
      @endif
    </label>
    @if ($uploadMultiple)
      {{-- Filled by photo-upload.js once files are picked: one row per file with its own caption. --}}
      <div class="flex max-h-[45vh] flex-col gap-3 overflow-y-auto" data-upload-list hidden></div>
      <template data-upload-row>
        <div class="flex items-start gap-3">
          <img alt="" class="size-16 shrink-0 rounded-box bg-base-200 object-cover" data-upload-thumb>
          <label class="flex min-w-0 flex-1 flex-col gap-1">
            <span class="truncate text-xs text-base-content/60" data-upload-name></span>
            <textarea name="captions[]" rows="2" class="textarea textarea-sm w-full" placeholder="Caption for this {{ $accept === 'image/*' ? 'photo' : 'file' }}"></textarea>
          </label>
        </div>
      </template>
    @endif
    <label class="flex flex-col gap-1" @if ($uploadMultiple) data-upload-shared-text @endif>
      <span class="text-sm font-medium">{{ $textLabel }}</span>
      <textarea name="{{ $textName }}" rows="3" class="textarea w-full"></textarea>
      @if ($uploadMultiple)
        <span class="text-xs text-base-content/60">Used for every {{ $accept === 'image/*' ? 'photo' : 'file' }} in this upload.</span>
      @endif
    </label>
    <div role="alert" class="alert alert-soft alert-error text-sm" data-upload-errors hidden></div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Upload</button>
    </div>
  </form>
@endcomponent
