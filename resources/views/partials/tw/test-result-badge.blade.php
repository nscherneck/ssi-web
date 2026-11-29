{{-- Test result as a coloured badge. Needs: $test. 2 = pass with deficiencies, 3 = fail. --}}
@php $tone = $test->test_result_id == 3 ? 'badge-error' : ($test->test_result_id == 2 ? 'badge-warning' : 'badge-success'); @endphp
<span class="badge badge-soft {{ $tone }} badge-sm whitespace-nowrap">{{ $test->testResult->name }}</span>
