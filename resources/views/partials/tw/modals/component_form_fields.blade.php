{{-- Component fields shared by New and Edit Component. Needs: $componentCategories. Optional: $component (editing). --}}
@php
  $c = isset($component) ? $component : null;
  $val = function ($field) use ($c) { return $c ? $c->$field : old($field); };
@endphp
@include('partials.tw.field', ['label' => 'Model Number', 'name' => 'model', 'required' => true, 'value' => $val('model'), 'attrs' => 'autocomplete="off"'])
<label class="flex flex-col gap-1">
  <span class="text-sm font-medium">Category<span class="text-error"> *</span></span>
  <select required name="component_category_id" class="select w-full">
    @if (! $c) <option value="" disabled @if (! old('component_category_id')) selected @endif>Select a category</option> @endif
    @foreach ($componentCategories as $category)
      <option value="{{ $category->id }}" @if ($val('component_category_id') == $category->id) selected @endif>{{ $category->name }}</option>
    @endforeach
  </select>
</label>
<label class="full flex flex-col gap-1">
  <span class="text-sm font-medium">Description<span class="text-error"> *</span></span>
  <textarea name="description" rows="5" class="textarea w-full" required>{{ $val('description') }}</textarea>
</label>
<label class="full flex flex-col gap-1">
  <span class="text-sm font-medium">Notes</span>
  <textarea name="notes" rows="4" class="textarea w-full">{{ $val('notes') }}</textarea>
  @include('partials.tw.markdown-hint')
</label>
<label class="full flex items-center gap-2">
  @if ($c) <input type="hidden" name="discontinued" value="0"> @endif {{-- store() treats any value as checked --}}
  <input type="checkbox" name="discontinued" value="1" class="checkbox checkbox-sm" @if ($val('discontinued') == 1) checked @endif>
  <span class="text-sm">Obsolete / discontinued</span>
</label>
