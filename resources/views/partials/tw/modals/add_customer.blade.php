@component('ui.modal', ['id' => 'addCustomerModal', 'title' => 'Add Customer', 'wide' => true])
  <form action="/customers" method="POST" class="form-grid">
    {{ csrf_field() }}
    <div class="full">@include('partials.tw.field', ['label' => 'Customer Name', 'name' => 'name', 'required' => true])</div>
    <div class="full">@include('partials.tw.field', ['label' => 'Address', 'name' => 'address1', 'required' => true])</div>
    @include('partials.tw.field', ['label' => 'Address Line 2', 'name' => 'address2'])
    @include('partials.tw.field', ['label' => 'Address Line 3', 'name' => 'address3'])
    @include('partials.tw.field', ['label' => 'City', 'name' => 'city', 'required' => true])
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">State<span class="text-error"> *</span></span>
      <select required name="state_id" class="select w-full">
        @foreach ($states as $state)
          <option value="{{ $state->id }}">{{ $state->state }}</option>
        @endforeach
      </select>
    </label>
    @include('partials.tw.field', ['label' => 'Zip', 'name' => 'zip', 'required' => true])
    @include('partials.tw.field', ['label' => 'Phone', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555'])
    @include('partials.tw.field', ['label' => 'Fax', 'name' => 'fax', 'type' => 'tel', 'placeholder' => '(555) 555-5555'])
    @include('partials.tw.field', ['label' => 'Website', 'name' => 'web', 'type' => 'url', 'placeholder' => 'http://www.example.com'])
    <div class="full">@include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email'])</div>
    <label class="full flex flex-col gap-1">
      <span class="text-sm font-medium">Notes</span>
      <textarea name="notes" rows="4" class="textarea w-full"></textarea>
      @include('partials.tw.markdown-hint')
    </label>
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Create Customer</button>
    </div>
  </form>
@endcomponent
