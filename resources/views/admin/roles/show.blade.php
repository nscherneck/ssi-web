@extends('admin.home')

@section('admin-title')
  Role: {{ $role->name }}
@endsection

@section('admin-content')
  <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
    @component('ui.card', ['title' => 'Users with this role', 'icon' => 'user', 'count' => $role->users->count(), 'flush' => true])
      <form method="POST" action="/admin/roleuser/{{ $role->id }}" class="flex gap-2 border-b border-base-300 p-3">
        {{ csrf_field() }}
        <select class="select select-sm flex-1" name="user_id" required>
          <option value="" disabled selected>Add a user…</option>
          @foreach ($users as $user)
            <option value="{{ $user->id }}">{{ $user->full_name }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Add</button>
      </form>
      <ul>
        @forelse ($assignedUsers as $assignedUser)
          <li class="border-t border-base-300 px-4 py-2.5 first:border-t-0">
            <a href="/admin/users/{{ $assignedUser->id }}" class="ssi-link font-medium">{{ $assignedUser->full_name }}</a>
          </li>
        @empty
          <li class="px-4 py-3 text-sm text-base-content/60">No users have this role.</li>
        @endforelse
      </ul>
    @endcomponent

    @component('ui.card', ['title' => 'Permissions', 'icon' => 'shield', 'count' => $role->permissions->count(), 'flush' => true])
      <form method="POST" action="/admin/permissionrole/{{ $role->id }}" class="flex gap-2 border-b border-base-300 p-3">
        {{ csrf_field() }}
        <select class="select select-sm flex-1" name="permission_id" required>
          <option value="" disabled selected>Attach a permission…</option>
          @foreach ($permissions as $permission)
            <option value="{{ $permission->id }}">{{ $permission->name }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Attach</button>
      </form>
      <div class="flex flex-wrap gap-2 p-3">
        @forelse ($attachedPermissions as $attachedPermission)
          <span class="badge badge-ghost">{{ $attachedPermission->name }}</span>
        @empty
          <span class="text-sm text-base-content/60">No permissions attached.</span>
        @endforelse
      </div>
    @endcomponent
  </div>
@endsection
