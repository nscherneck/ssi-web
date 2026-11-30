{{-- Previous / Next for a LengthAwarePaginator ($paginator). Hidden when there is one page. --}}
@if ($paginator->lastPage() > 1)
  <nav class="flex items-center justify-between gap-3 text-sm" aria-label="Pages">
    <span class="text-base-content/60">
      {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ number_format($paginator->total()) }}
    </span>
    <div class="join">
      <a href="{{ $paginator->previousPageUrl() ?: '#' }}" @if (!$paginator->onFirstPage()) data-live-link @endif class="btn btn-sm join-item {{ $paginator->onFirstPage() ? 'btn-disabled' : '' }}">Previous</a>
      <span class="btn btn-sm join-item pointer-events-none">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
      <a href="{{ $paginator->nextPageUrl() ?: '#' }}" @if ($paginator->hasMorePages()) data-live-link @endif class="btn btn-sm join-item {{ $paginator->hasMorePages() ? '' : 'btn-disabled' }}">Next</a>
    </div>
  </nav>
@endif
