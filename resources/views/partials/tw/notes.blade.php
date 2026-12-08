{{-- Notes card, shown only when there are notes. Needs: $model (the record). --}}
@if ($model->notes)
  @component('ui.card', ['title' => 'Notes', 'icon' => 'notes'])
    @include('partials.tw.markdown', ['text' => $model->notes])
  @endcomponent
@endif
