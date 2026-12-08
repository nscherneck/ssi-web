{{-- Contact fields. Needs $contact and $states. --}}
@php $ctOld = function ($field) use ($contact) { return old($field, $contact->$field); }; @endphp
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
  @include('partials.tw.field', ['label' => 'First Name', 'name' => 'first_name', 'value' => $ctOld('first_name'), 'required' => true, 'attrs' => 'autocomplete="off"'])
  @include('partials.tw.field', ['label' => 'Last Name', 'name' => 'last_name', 'value' => $ctOld('last_name'), 'attrs' => 'autocomplete="off"'])
  @include('partials.tw.field', ['label' => 'Title', 'name' => 'title', 'value' => $ctOld('title'), 'placeholder' => 'e.g. Facilities Manager', 'attrs' => 'autocomplete="off"'])
  <div class="hidden sm:block"></div>
  @include('partials.tw.field', ['label' => 'Mobile Phone', 'name' => 'mobile_phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $ctOld('mobile_phone')])
  @include('partials.tw.field', ['label' => 'Office Phone', 'name' => 'office_phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $ctOld('office_phone')])
  @include('partials.tw.field', ['label' => 'Fax', 'name' => 'fax', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $ctOld('fax')])
  <div class="hidden sm:block"></div>
  @include('partials.tw.field', ['label' => 'Email 1', 'name' => 'email1', 'type' => 'email', 'value' => $ctOld('email1')])
  @include('partials.tw.field', ['label' => 'Email 2', 'name' => 'email2', 'type' => 'email', 'value' => $ctOld('email2')])
  @include('partials.tw.address-fields', ['addressModel' => $contact])
  @include('partials.tw.field', ['label' => 'Web', 'name' => 'web', 'value' => $ctOld('web'), 'placeholder' => 'https://example.com'])
  <label class="flex flex-col gap-1 sm:col-span-2">
    <span class="text-sm font-medium">Notes</span>
    <textarea name="notes" rows="4" class="textarea w-full">{{ old('notes', $contact->notes) }}</textarea>
    @include('partials.tw.markdown-hint')
    @error('notes')<span class="text-xs text-error">{{ $message }}</span>@enderror
  </label>
</div>
