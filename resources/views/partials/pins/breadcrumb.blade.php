{{-- Where a pinned item lives, e.g. "Customer > Site". Needs: $pin. --}}
@php $pinItem = $pin->pinnable; @endphp
@if ($pin->type === 'site' && $pinItem->customer)
  {{ $pinItem->customer->name }}
@elseif ($pin->type === 'system' && $pinItem->site)
  {{ $pinItem->site->customer ? $pinItem->site->customer->name . ' / ' : '' }}{{ $pinItem->site->name }}
@elseif ($pin->type === 'component' && $pinItem->manufacturer)
  {{ $pinItem->manufacturer->name }}
@elseif (in_array($pin->type, ['job', 'workorder'], true) && $pinItem->site)
  {{ $pinItem->site->customer ? $pinItem->site->customer->name . ' / ' : '' }}{{ $pinItem->site->name }}
@endif
