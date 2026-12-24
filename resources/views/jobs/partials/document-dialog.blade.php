{{-- Add or edit a job document. Needs: $id, $title, $action, $categories. For editing
     pass $document (sends PUT, no file box); for adding, pass 'document' => null (file
     required), so a $document left over from a loop on the page isn't picked up. --}}
@php($jdDoc = $document ?? null)
@component('ui.modal', ['id' => $id, 'title' => $title])
  <form action="{{ $action }}" method="POST" @if (! $jdDoc) enctype="multipart/form-data" @endif class="flex flex-col gap-3">
    {{ csrf_field() }}
    @if ($jdDoc)
      {{ method_field('PUT') }}
    @else
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">File<span class="text-error"> *</span></span>
        <input type="file" name="document" class="file-input w-full" required>
      </label>
    @endif
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Category</span>
      <select name="job_document_category_id" class="select w-full">
        <option value="">No category</option>
        @foreach ($categories as $jdCategory)
          <option value="{{ $jdCategory->id }}" @if ($jdDoc && $jdDoc->job_document_category_id == $jdCategory->id) selected @endif>{{ $jdCategory->name }}</option>
        @endforeach
      </select>
    </label>
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">Description</span>
      <textarea name="description" rows="3" class="textarea w-full" maxlength="255">{{ $jdDoc ? $jdDoc->description : '' }}</textarea>
    </label>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">{{ $jdDoc ? 'Save' : 'Upload' }}</button>
    </div>
  </form>
@endcomponent
