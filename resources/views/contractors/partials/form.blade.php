{{-- Contractor fields. Needs $contractor and $states. --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
  <div class="sm:col-span-2">
    @include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'value' => old('name', $contractor->name), 'required' => true, 'attrs' => 'autocomplete="off"'])
  </div>
  @include('partials.tw.address-fields', ['addressModel' => $contractor])
  @include('partials.tw.field', ['label' => 'Phone', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => old('phone', $contractor->phone)])
  @include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'value' => old('email', $contractor->email)])
  @include('partials.tw.field', ['label' => 'Web', 'name' => 'web', 'value' => old('web', $contractor->web), 'placeholder' => 'https://example.com'])
</div>
