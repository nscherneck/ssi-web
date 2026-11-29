{{-- Where a pinned item lives, e.g. "Customer > Site". Needs: $pin. --}}
@php $pinItem = $pin->pinnable; @endphp
@if ($pin->type === 'site' && $pinItem->customer)
  {{ $pinItem->customer->name }}
@elseif ($pin->type === 'system' && $pinItem->site)
  {{ $pinItem->site->customer ? $pinItem->site->customer->name . ' / ' : '' }}{{ $pinItem->site->name }}
@endif
