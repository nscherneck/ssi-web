@component('components.tw.modal', ['id' => 'addTestModal', 'title' => 'Add Test'])
  <form action="/system/{{ $system->id }}/tests/store" method="POST" class="flex flex-col gap-3">
    {{ csrf_field() }}
    @include('partials.tw.field', ['label' => 'Test date', 'name' => 'test_date', 'type' => 'date', 'value' => $now, 'required' => true])
    @foreach ([
      ['technician_id', 'Technician', $technicians, function ($t) { return $t->first_name . ' ' . $t->last_name; }],
      ['test_type_id', 'Test type', $testTypes, function ($t) { return $t->name; }],
      ['test_result_id', 'Result', $testResults, function ($t) { return $t->name; }],
    ] as $select)
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">{{ $select[1] }}<span class="text-error"> *</span></span>
        <select name="{{ $select[0] }}" class="select w-full" required>
          <option value="" disabled selected>Select</option>
          @foreach ($select[2] as $option)
            <option value="{{ $option->id }}">{{ $select[3]($option) }}</option>
          @endforeach
        </select>
      </label>
    @endforeach
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary">Add Test</button>
    </div>
  </form>
@endcomponent
