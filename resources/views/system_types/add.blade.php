@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Add System Type')

@section('content')
{{-- Older duplicate of Admin › System Types, kept because /createsystemtype still routes here. --}}
<main class="page">
  @include('partials.tw.flash')
  @component('ui.page-header', ['title' => 'Add System Type', 'icon' => 'system'])
  @endcomponent
  @include('ui.inline-create', ['action' => '/createsystemtype', 'name' => 'type', 'placeholder' => 'e.g. FM-200', 'button' => 'Add System Type'])
  <div class="flex flex-wrap gap-2">
    @foreach ($systemTypes as $systemType)
      <span class="badge badge-ghost badge-lg">{{ $systemType->type }}</span>
    @endforeach
  </div>
</main>
@endsection
