@extends('admin.home')

@section('admin-title')
  System Types
@endsection

@section('admin-content')
  @include('ui.inline-create', ['action' => '/admin/systemtypes', 'name' => 'type', 'placeholder' => 'e.g. FM-200', 'button' => 'Add System Type'])
  <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($systemTypes as $systemType)
      <div class="flex items-center gap-3 rounded-box border border-base-300 bg-base-100 px-4 py-3 shadow-xs">
        <span class="text-info">@include('partials.icon', ['name' => 'system'])</span>
        <span class="min-w-0 flex-1 truncate font-medium">{{ $systemType->type }}</span>
        <span class="badge badge-ghost badge-sm num" title="Systems">{{ $systemType->systems->count() }}</span>
      </div>
    @endforeach
  </div>
@endsection
