{{-- Deficiencies or notes on a test. Needs: $title, $icon, $items, $field (text column),
     $kind ('Deficiency' or 'testNote', used in dialog ids), $base (URL prefix for the item, e.g.
     /tests/1/deficiencies), $perm (permission noun, e.g. 'Test Deficiency'), $addTarget, $empty. --}}
@component('components.tw.card', ['title' => $title, 'icon' => $icon, 'count' => count($items), 'flush' => true])
  @slot('actions')
    @can('Create ' . $perm)
      <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#{{ $addTarget }}">
        @include('partials.icon', ['name' => 'plus']) Add
      </button>
    @endcan
  @endslot
  @if (count($items))
    <ul>
      @foreach ($items as $item)
        <li class="flex items-start gap-3 border-t border-base-300 px-4 py-3 first:border-t-0">
          <div class="min-w-0 flex-1">
            <div class="text-sm leading-relaxed">{!! nl2br(e($item->{$field})) !!}</div>
            <div class="mt-1 text-xs text-base-content/50">{{ $item->addedBy->first_name }}</div>
          </div>
          @can('Edit ' . $perm)
            <button type="button" class="btn btn-ghost btn-xs btn-square" data-toggle="modal" data-target="#update{{ $item->id }}{{ $kind }}Modal" aria-label="Edit">
              @include('partials.icon', ['name' => 'edit', 'iconSize' => 14])
            </button>
          @endcan
          @can('Delete ' . $perm)
            <button type="button" class="btn btn-ghost btn-xs btn-square text-error" data-toggle="modal" data-target="#delete{{ $item->id }}{{ $kind }}Modal" aria-label="Delete">
              @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
            </button>
          @endcan
        </li>
      @endforeach
    </ul>
  @else
    <p class="p-4 text-sm text-base-content/60">{{ $empty }}</p>
  @endif
@endcomponent

@foreach ($items as $item)
  @can('Edit ' . $perm)
    @include('partials.tw.modals.edit_text', [
      'id' => 'update' . $item->id . $kind . 'Modal', 'title' => 'Edit', 'action' => $base . '/' . $item->id . '/update',
      'name' => $field, 'label' => $title === 'Notes' ? 'Note' : 'Description', 'value' => $item->{$field},
    ])
  @endcan
  @can('Delete ' . $perm)
    @component('components.tw.confirm-delete', ['id' => 'delete' . $item->id . $kind . 'Modal', 'action' => $base . '/' . $item->id . '/delete'])
      This can't be undone.
    @endcomponent
  @endcan
@endforeach
