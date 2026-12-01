@extends('admin.home')

@section('admin-title')
  Users
@endsection

@section('admin-content')
  @component('ui.card', ['flush' => true])
    <div class="table-wrap">
      <table class="table table-sm">
        <thead>
          <tr><th>Name</th><th>Email</th><th class="text-center">Service</th><th class="text-center">Install</th><th>Last login</th><th>User since</th></tr>
        </thead>
        <tbody>
          @foreach ($users as $user)
            <tr class="hover:bg-base-200/60">
              <td class="whitespace-nowrap font-medium"><a href="/admin/users/{{ $user->id }}" class="ssi-link">{{ $user->full_name }}</a></td>
              <td>{{ $user->email }}</td>
              <td class="text-center text-success">@if ($user->is_service_technician)@include('partials.icon', ['name' => 'check-circle', 'iconSize' => 16])@endif</td>
              <td class="text-center text-success">@if ($user->is_installation_technician)@include('partials.icon', ['name' => 'check-circle', 'iconSize' => 16])@endif</td>
              <td class="whitespace-nowrap text-base-content/70">{{ $user->last_login ? $user->last_login->diffForHumans() : '' }}</td>
              <td class="whitespace-nowrap text-base-content/70">{{ $user->created_at ? $user->created_at->format('M j, Y') : '' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endcomponent

  @component('ui.card', ['title' => 'Add user', 'icon' => 'plus'])
    <form method="POST" action="/admin/users" class="form-grid">
      {{ csrf_field() }}
      @include('partials.tw.field', ['label' => 'First Name', 'name' => 'first_name', 'value' => old('first_name'), 'required' => true, 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Last Name', 'name' => 'last_name', 'value' => old('last_name'), 'required' => true, 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'value' => old('email'), 'required' => true, 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Confirm Email', 'name' => 'email_confirmation', 'type' => 'email', 'value' => old('email_confirmation'), 'required' => true, 'attrs' => 'autocomplete="off"'])
      @include('partials.tw.field', ['label' => 'Password', 'name' => 'password', 'type' => 'password', 'placeholder' => 'At least 6 characters', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="6"'])
      @include('partials.tw.field', ['label' => 'Re-enter Password', 'name' => 'password_confirmation', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="6"'])
      <div class="full flex flex-wrap gap-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_service_technician" value="1" class="checkbox checkbox-sm" checked> Service technician</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_installation_technician" value="1" class="checkbox checkbox-sm" checked> Installation technician</label>
      </div>
      <div class="full flex justify-end"><button type="submit" class="btn btn-primary">Add User</button></div>
    </form>
  @endcomponent
@endsection
