{{-- Notes card, shown only when there are notes. Needs: $model (the record). --}}
@if ($model->notes)
  @component('components.tw.card', ['title' => 'Notes', 'icon' => 'notes'])
    <div class="text-sm leading-relaxed">{!! nl2br(e($model->notes)) !!}</div>
  @endcomponent
@endif
