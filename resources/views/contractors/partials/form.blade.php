{{-- Contractor fields. Needs $contractor and $states. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
  <div class="sm:col-span-2">
    @include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'value' => old('name', $contractor->name), 'required' => true, 'attrs' => 'autocomplete="off"'])
  </div>
  @include('partials.tw.address-fields', ['addressModel' => $contractor])
  @include('partials.tw.field', ['label' => 'Phone', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => old('phone', $contractor->phone)])
  @include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'value' => old('email', $contractor->email)])
  @include('partials.tw.field', ['label' => 'Web', 'name' => 'web', 'value' => old('web', $contractor->web), 'placeholder' => 'https://example.com'])
  <label class="flex flex-col gap-1 sm:col-span-2">
    <span class="text-sm font-medium">Notes</span>
    <textarea name="notes" rows="4" class="textarea w-full">{{ old('notes', $contractor->notes) }}</textarea>
    @include('partials.tw.markdown-hint')
    @error('notes')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
</div>
