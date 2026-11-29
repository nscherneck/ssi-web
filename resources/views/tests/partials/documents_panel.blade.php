@component('components.tw.card', ['title' => 'Reports', 'icon' => 'folder', 'count' => count($test->reports), 'flush' => true])
  @slot('actions')
    @can('Create Test Document')
      <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addReportModal">
        @include('partials.icon', ['name' => 'plus']) Add Report
      </button>
    @endcan
  @endslot
  @if (count($test->reports))
    <ul>
      @foreach ($test->reports as $report)
        <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
          <span class="text-base-content/50">@include('partials.icon', ['name' => 'file'])</span>
          <div class="min-w-0 flex-1">
            <a href="/tests/document/{{ $report->id }}/" target="_blank" class="ssi-link font-medium">Report</a>
            @if ($report->description)
              <div class="text-xs text-base-content/60">{{ $report->description }}</div>
            @endif
          </div>
          @can('Edit Test Document')
            <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#update{{ $report->id }}ReportModal" aria-label="Edit description">
              @include('partials.icon', ['name' => 'edit', 'iconSize' => 14])
            </button>
          @endcan
          @can('Delete Test Document')
            <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#delete{{ $report->id }}ReportModal" aria-label="Delete report">
              @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
            </button>
          @endcan
        </li>
      @endforeach
    </ul>
  @else
    <p class="p-4 text-sm text-base-content/60">No reports yet.</p>
  @endif
@endcomponent

@foreach ($test->reports as $report)
  @can('Edit Test Document')
    @include('partials.tw.modals.edit_text', [
      'id' => 'update' . $report->id . 'ReportModal', 'title' => 'Edit Report', 'action' => '/tests/document/' . $report->id,
      'name' => 'description', 'label' => 'Description', 'value' => $report->description,
    ])
  @endcan
  @can('Delete Test Document')
    @component('components.tw.confirm-delete', ['id' => 'delete' . $report->id . 'ReportModal', 'action' => '/tests/document/' . $report->id])
      This deletes the report file.
    @endcomponent
  @endcan
@endforeach
