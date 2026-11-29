@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Docs & Resources')

@section('content')
<main class="page">
  @component('ui.page-header', ['title' => 'Docs & Resources', 'icon' => 'folder'])
  @endcomponent
  <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
    @foreach (['Templates', 'Codes & Standards', 'Other'] as $section)
      @component('ui.card', ['title' => $section, 'icon' => 'file'])
        <p class="text-sm text-base-content/60">No documents yet.</p>
      @endcomponent
    @endforeach
  </div>
</main>
@endsection
