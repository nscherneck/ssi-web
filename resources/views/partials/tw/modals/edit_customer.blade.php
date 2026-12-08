@component('ui.modal', ['id' => 'updateCustomerModal', 'title' => 'Edit Customer', 'wide' => true])
  <form action="/customers/{{ $customer->id }}" method="POST" class="form-grid">
    {{ csrf_field() }}
    {{ method_field('PUT') }}
    <div class="full">@include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'value' => $customer->name])</div>
    <div class="full">@include('partials.tw.field', ['label' => 'Address', 'name' => 'address1', 'value' => $customer->address1])</div>
    @include('partials.tw.field', ['label' => 'Address Line 2', 'name' => 'address2', 'value' => $customer->address2])
    @include('partials.tw.field', ['label' => 'Address Line 3', 'name' => 'address3', 'value' => $customer->address3])
    @include('partials.tw.field', ['label' => 'City', 'name' => 'city', 'value' => $customer->city])
    <label class="flex flex-col gap-1">
      <span class="text-sm font-medium">State</span>
      <select name="state_id" class="select w-full">
        @foreach ($states as $state)
          <option value="{{ $state->id }}" @if ($state->id == $customer->state_id) selected @endif>{{ $state->state }}</option>
        @endforeach
      </select>
    </label>
    @include('partials.tw.field', ['label' => 'Zip', 'name' => 'zip', 'value' => $customer->zip])
    @include('partials.tw.field', ['label' => 'Phone', 'name' => 'phone', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $customer->phone])
    @include('partials.tw.field', ['label' => 'Fax', 'name' => 'fax', 'type' => 'tel', 'placeholder' => '(555) 555-5555', 'value' => $customer->fax])
    @include('partials.tw.field', ['label' => 'Website', 'name' => 'web', 'value' => $customer->web])
    <div class="full">@include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'value' => $customer->email])</div>
    <label class="full flex flex-col gap-1">
      <span class="text-sm font-medium">Notes</span>
      <textarea name="notes" rows="5" class="textarea w-full">{{ $customer->notes }}</textarea>
      @include('partials.tw.markdown-hint')
    </label>
    <div class="full flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Save</button>
    </div>
  </form>
@endcomponent
