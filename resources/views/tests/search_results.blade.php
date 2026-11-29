@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Tests Search Results')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('components.tw.page-header', [
    'title' => 'Test Search',
    'subtitle' => $tests->count() . ' ' . str_plural('test', $tests->count()) . ' found',
    'icon' => 'clipboard',
  ])
  @endcomponent

  @component('components.tw.card', ['title' => 'Filter tests', 'icon' => 'search'])
    <form action="/tests/search" method="POST" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
      {{ csrf_field() }}
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">Customer</span>
        <select name="customer_id" class="select w-full">
          <option value="0">Any customer</option>
          @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @if (request('customer_id') == $customer->id) selected @endif>{{ $customer->name }}</option>
          @endforeach
        </select>
      </label>
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">Result</span>
        <select name="test_result_id" class="select w-full">
          <option value="0">Any result</option>
          @foreach ($testResults as $result)
            <option value="{{ $result->id }}" @if (request('test_result_id') == $result->id) selected @endif>{{ $result->name }}</option>
          @endforeach
        </select>
      </label>
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">System type</span>
        <select name="system_type_id" class="select w-full">
          <option value="0">Any type</option>
          @foreach ($systemTypes as $type)
            <option value="{{ $type->id }}" @if (request('system_type_id') == $type->id) selected @endif>{{ $type->type }}</option>
          @endforeach
        </select>
      </label>
      @include('partials.tw.field', ['label' => 'From', 'name' => 'start_date', 'type' => 'date', 'value' => request('start_date')])
      @include('partials.tw.field', ['label' => 'To', 'name' => 'end_date', 'type' => 'date', 'value' => request('end_date')])
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">Has reports</span>
        <select name="has_reports" class="select w-full">
          <option value="">Either</option>
          <option value="1" @if (request('has_reports') == 1) selected @endif>Yes</option>
          <option value="2" @if (request('has_reports') == 2) selected @endif>No</option>
        </select>
      </label>
      <div class="flex justify-end sm:col-span-2 lg:col-span-3">
        <button type="submit" class="btn btn-primary">@include('partials.icon', ['name' => 'search']) Search</button>
      </div>
    </form>
  @endcomponent

  @component('components.tw.card', ['flush' => true])
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr>
            <th>Date</th><th>System</th><th class="hidden md:table-cell">System type</th><th class="hidden lg:table-cell">Test type</th>
            <th>Result</th><th class="hidden text-center sm:table-cell">Reports</th><th class="hidden lg:table-cell">Technician</th>
            <th class="hidden text-center xl:table-cell">Components</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($tests as $test)
            <tr class="hover:bg-base-200/60 {{ $test->test_result_id == 2 ? 'bg-warning/10' : ($test->test_result_id == 3 ? 'bg-error/10' : '') }}">
              <td class="whitespace-nowrap"><a href="{{ $test->path() }}" class="ssi-link font-medium">{{ $test->formatted_test_date }}</a></td>
              <td>
                <div class="trail">
                  <a href="{{ $test->system->site->customer->path() }}" class="ssi-link">{{ $test->system->site->customer->name }}</a>
                  <a href="{{ $test->system->site->path() }}" class="ssi-link">{{ $test->system->site->name }}</a>
                  <a href="{{ $test->system->path() }}" class="ssi-link font-semibold">{{ $test->system->name }}</a>
                </div>
              </td>
              <td class="hidden md:table-cell">{{ $test->system->systemType->type }}</td>
              <td class="hidden lg:table-cell">{{ $test->testType->name }}</td>
              <td>{{ $test->testResult->name }}</td>
              <td class="num hidden text-center sm:table-cell">{{ $test->reports->count() }}</td>
              <td class="hidden lg:table-cell">{{ $test->technician->first_name }}</td>
              <td class="num hidden text-center xl:table-cell">{{ $test->system->components->sum('pivot.quantity') }}</td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-base-content/60">No tests match this search.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @endcomponent
</main>
@endsection
