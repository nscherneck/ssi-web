@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Service')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', ['title' => 'Service', 'subtitle' => 'Systems due for test and recent tests', 'icon' => 'clipboard'])
    <a href="/service/metrics" class="btn btn-sm">Service Metrics</a>
  @endcomponent

  @component('ui.card', ['title' => 'Systems due for test', 'icon' => 'calendar', 'count' => $systemsDueForTest->count(), 'flush' => true])
    <div class="p-3">@include('partials.systems_due_map')</div>
    @if ($systemsDueForTest->count())
      <div class="table-wrap">
        <table class="table table-sm">
          <thead><tr><th>Due</th><th>System</th><th>Type</th><th class="text-right">Components</th></tr></thead>
          <tbody>
            @foreach ($systemsDueForTest as $system)
              <tr class="hover:bg-base-200/60">
                <td class="whitespace-nowrap font-medium">{{ $system->next_test_date->format('F') }}</td>
                <td class="min-w-64">
                  <a href="{{ $system->path() }}" class="ssi-link font-medium">{{ $system->name }}</a>
                  <div class="trail text-xs text-base-content/60">
                    <a href="{{ $system->site->customer->path() }}" class="ssi-link">{{ $system->site->customer->name }}</a>
                    <a href="{{ $system->site->path() }}" class="ssi-link">{{ $system->site->name }}</a>
                  </div>
                </td>
                <td class="whitespace-nowrap text-base-content/70">{{ $system->systemType->type }}</td>
                <td class="num text-right">{{ $system->components->sum('pivot.quantity') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="px-4 pb-4 text-sm text-base-content/60">Nothing is due right now.</p>
    @endif
  @endcomponent

  @component('ui.card', ['title' => 'Recent tests', 'icon' => 'check-circle', 'count' => $tests->count(), 'flush' => true])
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr><th>Date</th><th>System</th><th>Type</th><th>Test</th><th>Result</th><th>Tech</th><th class="text-right">Reports</th></tr>
        </thead>
        <tbody>
          @foreach ($tests as $test)
            <tr class="hover:bg-base-200/60">
              <td class="whitespace-nowrap"><a href="/tests/{{ $test->id }}" class="ssi-link font-medium">{{ $test->test_date->format('D, M j') }}</a></td>
              <td class="min-w-64">
                <a href="{{ $test->system->path() }}" class="ssi-link font-medium">{{ $test->system->name }}</a>
                <div class="trail text-xs text-base-content/60">
                  <a href="{{ $test->system->site->customer->path() }}" class="ssi-link">{{ $test->system->site->customer->name }}</a>
                  <a href="{{ $test->system->site->path() }}" class="ssi-link">{{ $test->system->site->name }}</a>
                </div>
              </td>
              <td class="whitespace-nowrap text-base-content/70">{{ $test->system->systemType->type }}</td>
              <td class="whitespace-nowrap">{{ $test->testType->name }}</td>
              <td>@include('partials.tw.test-result-badge')</td>
              <td class="whitespace-nowrap">{{ $test->technician->first_name }}</td>
              <td class="num text-right">{{ $test->reports->count() }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endcomponent

  @component('ui.card', ['title' => 'Find tests', 'icon' => 'search'])
    <form action="/tests/search" method="POST" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {{ csrf_field() }}
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">Customer</span>
        <select name="customer_id" class="select w-full">
          <option value="0">Any customer</option>
          @foreach ($customers as $customer)
            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
          @endforeach
        </select>
      </label>
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">Result</span>
        <select name="test_result_id" class="select w-full">
          <option value="0">Any result</option>
          @foreach ($testResults as $result)
            <option value="{{ $result->id }}">{{ $result->name }}</option>
          @endforeach
        </select>
      </label>
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">System Type</span>
        <select name="system_type_id" class="select w-full">
          <option value="0">Any type</option>
          @foreach ($systemTypes as $type)
            <option value="{{ $type->id }}">{{ $type->type }}</option>
          @endforeach
        </select>
      </label>
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">From</span>
        <input type="date" name="start_date" class="input w-full">
      </label>
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">To</span>
        <input type="date" name="end_date" class="input w-full">
      </label>
      <label class="flex flex-col gap-1">
        <span class="text-sm font-medium">Has Reports</span>
        <select name="has_reports" class="select w-full">
          <option value="">Either</option>
          <option value="1">Yes</option>
          <option value="2">No</option>
        </select>
      </label>
      <div class="flex justify-end sm:col-span-2 lg:col-span-3">
        <button type="submit" class="btn btn-primary">@include('partials.icon', ['name' => 'search']) Search</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
