{{-- File upload dialog (photo or document). Needs: $id, $title, $action, $fileName, $accept,
     $textName and $textLabel (the caption / description box). Photos (accept image/*) are shrunk
     in the browser before upload by public/js/photo-upload.js. --}}
@component('ui.modal', ['id' => $id, 'title' => $title])
  <form action="{{ $action }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
    {{ csrf_field() }}
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">File<span class="text-error"> *</span></span>
      <input type="file" name="{{ $fileName }}" @if ($accept) accept="{{ $accept }}" @endif class="file-input w-full" required
             @if ($accept === 'image/*') data-shrink-photo="3000" @endif>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">{{ $textLabel }}</span>
      <textarea name="{{ $textName }}" rows="3" class="textarea w-full"></textarea>
    </label>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Upload</button>
    </div>
  </form>
@endcomponent
