{{-- Label / value rows for a details section. Needs $detailRows ([label, HTML], values already
     escaped; '' shows "None") and $detailModel (for Added / Edited). --}}
<dl class="divide-y divide-base-300">
  @foreach ($detailRows as $detailRow)
    <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-[10rem_1fr] sm:gap-4">
      <dt class="text-sm font-medium">{{ $detailRow[0] }}</dt>
      <dd class="whitespace-pre-line break-words text-sm text-base-content/70">@if (trim($detailRow[1]) === '')<span class="text-base-content/40">None</span>@else{!! $detailRow[1] !!}@endif</dd>
    </div>
  @endforeach
  <div class="py-3">@include('partials.tw.meta', ['model' => $detailModel])</div>
</dl>
