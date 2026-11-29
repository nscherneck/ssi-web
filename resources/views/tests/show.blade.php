@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Test')

@section('content')
@php
  $resultName = $test->testResult->name;
  $hasDeficiencies = in_array($resultName, ['Pass with Deficiencies', 'Fail with Deficiencies']);
  $hasNotes = in_array($resultName, ['Pass with Notes', 'Pass with Deficiencies', 'Fail with Deficiencies']);
  $resultBadge = stripos($resultName, 'fail') !== false ? 'badge-error' : (stripos($resultName, 'with') !== false ? 'badge-warning' : 'badge-success');
@endphp
<main class="page">
  @include('partials.tw.flash')

  @component('components.tw.page-header', [
    'title' => $test->testType->name,
    'subtitle' => $test->test_date->format('F j, Y') . ' · ' . $test->system->name,
    'icon' => 'clipboard',
    'crumbs' => [
      'Customers' => '/customers',
      $test->system->site->customer->name => $test->system->site->customer->path(),
      $test->system->site->name => $test->system->site->path(),
      $test->system->name => $test->system->path(),
      $test->testType->name . ' – ' . $test->test_date->format('M j, Y') => null,
    ],
  ])
    @include('partials.tw.edit-delete-buttons', [
      'editPermission' => 'Edit Test', 'editTarget' => 'updateTestModal',
      'deletePermission' => 'Delete Test', 'deleteTarget' => 'deleteTestModal',
    ])
  @endcomponent

  <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
    <div class="col-span-2 rounded-box border border-base-300 bg-base-100 p-4 shadow-xs sm:col-span-1">
      <div class="text-xs font-semibold uppercase tracking-wider text-base-content/60">Result</div>
      <div class="mt-1"><span class="badge badge-soft {{ $resultBadge }}">{{ $resultName }}</span></div>
    </div>
    <div class="rounded-box border border-base-300 bg-base-100 p-4 shadow-xs">
      <div class="text-xs font-semibold uppercase tracking-wider text-base-content/60">Test date</div>
      <div class="mt-1 font-semibold">{{ $test->test_date->format('F j, Y') }}</div>
    </div>
    <div class="rounded-box border border-base-300 bg-base-100 p-4 shadow-xs">
      <div class="text-xs font-semibold uppercase tracking-wider text-base-content/60">Technician</div>
      <div class="mt-1 font-semibold">{{ $test->technician->first_name }} {{ $test->technician->last_name }}</div>
    </div>
  </div>

  @include('tests.partials.documents_panel')

  @if ($hasDeficiencies || $hasNotes)
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
      @if ($hasDeficiencies)
        @include('tests.partials.entries_card', [
          'title' => 'Deficiencies', 'icon' => 'warning', 'items' => $test->testDeficiencies, 'field' => 'description',
          'kind' => 'Deficiency', 'base' => '/tests/' . $test->id . '/deficiencies', 'perm' => 'Test Deficiency',
          'addTarget' => 'addDeficiencyModal', 'empty' => 'No deficiencies recorded.',
        ])
      @endif
      @if ($hasNotes)
        @include('tests.partials.entries_card', [
          'title' => 'Notes', 'icon' => 'notes', 'items' => $test->testNotes, 'field' => 'note',
          'kind' => 'testNote', 'base' => '/tests/' . $test->id . '/testnotes', 'perm' => 'Test Note',
          'addTarget' => 'addTestNoteModal', 'empty' => 'No notes yet.',
        ])
      @endif
    </div>
  @endif
</main>

@can('Create Test Deficiency')
  @include('partials.tw.modals.add_text', ['id' => 'addDeficiencyModal', 'title' => 'Add Deficiency',
    'action' => '/tests/' . $test->id . '/deficiencies/store', 'name' => 'description', 'label' => 'Description'])
@endcan
@can('Create Test Note')
  @include('partials.tw.modals.add_text', ['id' => 'addTestNoteModal', 'title' => 'Add Note',
    'action' => '/tests/' . $test->id . '/testnotes/store', 'name' => 'note', 'label' => 'Note'])
@endcan
@can('Create Test Document')
  @include('partials.tw.modals.upload', [
    'id' => 'addReportModal', 'title' => 'Add a Report', 'action' => '/tests/' . $test->id . '/document',
    'fileName' => 'report', 'accept' => '', 'textName' => 'description', 'textLabel' => 'Description',
  ])
@endcan
@can('Edit Test')
  @component('components.tw.modal', ['id' => 'updateTestModal', 'title' => 'Edit Test'])
    <form action="/tests/{{ $test->id }}/update" method="POST" class="flex flex-col gap-3">
      {{ csrf_field() }}
      {{ method_field('PUT') }}
      @include('partials.tw.field', ['label' => 'Date of completion', 'name' => 'test_date', 'type' => 'date', 'value' => $test->test_date->format('Y-m-d')])
      @foreach ([
        ['technician_id', 'Technician', $technicians, $test->technician->id, function ($t) { return $t->first_name . ' ' . $t->last_name; }],
        ['test_type_id', 'Type', $testTypes, $test->testType->id, function ($t) { return $t->name; }],
        ['test_result_id', 'Result', $testResults, $test->testResult->id, function ($t) { return $t->name; }],
      ] as $select)
        <label class="flex flex-col gap-1">
          <span class="text-sm font-medium">{{ $select[1] }}</span>
          <select name="{{ $select[0] }}" class="select w-full">
            @foreach ($select[2] as $option)
              <option value="{{ $option->id }}" @if ($option->id == $select[3]) selected @endif>{{ $select[4]($option) }}</option>
            @endforeach
          </select>
        </label>
      @endforeach
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  @endcomponent
@endcan
@can('Delete Test')
  @component('components.tw.confirm-delete', ['id' => 'deleteTestModal', 'action' => '/tests/' . $test->id . '/delete'])
    This deletes the test record.
  @endcomponent
@endcan
@endsection
