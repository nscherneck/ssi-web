{{-- Added / edited by. Needs: $model (the record). --}}
<dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-xs text-base-content/60">
  <dt>Added</dt><dd>{{ $model->formatted_created_at }} by {{ $model->addedBy ? $model->addedBy->full_name : 'unknown' }}</dd>
  @if ($model->updated_by)
    <dt>Edited</dt><dd>{{ $model->formatted_updated_at }} by {{ $model->updatedBy ? $model->updatedBy->full_name : 'unknown' }}</dd>
  @endif
</dl>
