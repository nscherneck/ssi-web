@extends('admin.home')

@section('admin-title')
  {{ $user->full_name }}
@endsection

@section('admin-content')
  <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
    @component('ui.card', ['title' => 'Account', 'icon' => 'user'])
      <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1.5 text-sm">
        <dt class="text-base-content/60">First name</dt><dd>{{ $user->first_name }}</dd>
        <dt class="text-base-content/60">Last name</dt><dd>{{ $user->last_name }}</dd>
        <dt class="text-base-content/60">Email</dt><dd class="min-w-0 break-all">{{ $user->email }}</dd>
        <dt class="text-base-content/60">Service tech</dt><dd>{{ $user->is_service_technician ? 'Yes' : 'No' }}</dd>
        <dt class="text-base-content/60">Install tech</dt><dd>{{ $user->is_installation_technician ? 'Yes' : 'No' }}</dd>
        <dt class="text-base-content/60">Roles</dt>
        <dd class="flex flex-wrap gap-1">
          @forelse ($user->roles as $role)
            <a href="/admin/roles/{{ $role->id }}" class="badge badge-soft badge-info">{{ $role->name }}</a>
          @empty
            <span class="text-base-content/60">None</span>
          @endforelse
        </dd>
      </dl>
    @endcomponent

    @component('ui.card', ['title' => 'Change password', 'icon' => 'shield'])
      @if ($user->isAdmin())
        <p class="text-sm text-base-content/60">This user is an admin, so their password can't be changed here. They can change it from their own profile.</p>
      @else
        <form method="POST" action="/admin/users/{{ $user->id }}/password" class="flex flex-col gap-3">
          {{ csrf_field() }}
          {{ method_field('PATCH') }}
          @include('partials.tw.field', ['label' => 'New Password', 'name' => 'password', 'type' => 'password', 'placeholder' => 'At least 6 characters', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="6"'])
          @include('partials.tw.field', ['label' => 'Confirm New Password', 'name' => 'password_confirmation', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="6"'])
          <div class="flex justify-end"><button type="submit" class="btn btn-primary">Set Password</button></div>
        </form>
      @endif
    @endcomponent
  </div>
@endsection
