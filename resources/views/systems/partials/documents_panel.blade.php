@component('components.tw.card', ['id' => 'documents', 'title' => 'Documents', 'icon' => 'folder', 'count' => count($documents), 'flush' => true])
  @slot('actions')
    @can('Create System Document')
      <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSystemDocumentModal">
        @include('partials.icon', ['name' => 'plus']) Add Document
      </button>
    @endcan
  @endslot
  @if (count($documents))
    <ul>
      @foreach ($documents as $document)
        <li class="flex items-center gap-3 border-t border-base-300 px-4 py-2.5 first:border-t-0">
          <span class="text-base-content/50">@include('partials.icon', ['name' => 'file'])</span>
          <div class="min-w-0 flex-1">
            <a href="/systems/document/{{ $document->id }}" target="_blank" class="ssi-link block truncate font-medium">{{ $document->fullDocumentName }}</a>
            @if ($document->description)
              <div class="text-xs text-base-content/60">{{ $document->description }}</div>
            @endif
          </div>
          <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#update{{ $document->id }}SystemDocumentModal" aria-label="Edit description">
            @include('partials.icon', ['name' => 'edit', 'iconSize' => 14])
          </button>
          <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#delete{{ $document->id }}SystemDocumentModal" aria-label="Delete document">
            @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
          </button>
        </li>
      @endforeach
    </ul>
  @else
    <p class="p-4 text-sm text-base-content/60">No documents yet.</p>
  @endif
@endcomponent

@foreach ($documents as $document)
  @include('partials.tw.modals.edit_text', [
    'id' => 'update' . $document->id . 'SystemDocumentModal', 'title' => 'Edit Document',
    'action' => '/systems/document/' . $document->id, 'name' => 'description', 'label' => 'Description',
    'value' => $document->description,
  ])
  @component('components.tw.confirm-delete', ['id' => 'delete' . $document->id . 'SystemDocumentModal', 'action' => '/systems/document/' . $document->id])
    This deletes {{ $document->fullDocumentName }}.
  @endcomponent
@endforeach
