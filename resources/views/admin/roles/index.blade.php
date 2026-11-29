@extends('admin.home')

@section('admin-title')
  Roles
@endsection

@section('admin-content')
  @include('ui.inline-create', ['action' => '/admin/roles', 'name' => 'name', 'placeholder' => 'e.g. Administrator', 'button' => 'Add Role'])
  <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($roles as $role)
      <a href="/admin/roles/{{ $role->id }}" class="flex items-center gap-3 rounded-box border border-base-300 bg-base-100 px-4 py-3 font-medium shadow-xs hover:border-primary/50">
        <span class="text-info">@include('partials.icon', ['name' => 'shield'])</span>
        {{ $role->name }}
      </a>
    @endforeach
  </div>
@endsection
