@extends('admin.home')

@section('admin-title')
  Permissions
@endsection

@section('admin-content')
  @include('ui.inline-create', ['action' => '/admin/permissions', 'name' => 'name', 'placeholder' => 'e.g. Create Customer', 'button' => 'Add Permission'])
  <div class="flex flex-wrap gap-2">
    @foreach ($permissions as $permission)
      <span class="badge badge-ghost badge-lg">{{ $permission->name }}</span>
    @endforeach
  </div>
@endsection
