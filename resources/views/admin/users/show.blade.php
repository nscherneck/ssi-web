@extends('admin.home')

@section('admin-title')
  {{ $user->full_name }}
@endsection

@section('admin-content')
  <div class="row">
    <div class="col-lg-6 col-lg-offset-3">
      <div class="panel panel-default">
        <div class="panel-body">
          <form>
            <div class="form-group">
              <label for="first_name">First Name</label>
              <input type="email" class="form-control" name="first_name"
              placeholder="Email" value="{{ $user->first_name }}" disabled>
            </div>
            <div class="form-group">
              <label for="last_name">Last Name</label>
              <input type="email" class="form-control" name="last_name"
              placeholder="Email" value="{{ $user->last_name }}" disabled>
            </div>
            <div class="form-group">
              <label for="email">Email</label>
              <input type="email" class="form-control" name="email"
              placeholder="Email" value="{{ $user->email }}" disabled>
            </div>
            <div class="row">
              <div class="col-lg-6 text-center">
                <div class="checkbox">
                  <label>
                    <input type="checkbox" {{ $user->is_service_technician ? 'checked' : '' }} disabled> Service Technician
                  </label>
                </div>
              </div>
              <div class="col-lg-6 text-center">
                <div class="checkbox">
                  <label>
                    <input type="checkbox" {{ $user->is_installation_technician ? 'checked' : '' }} disabled> Install Technician
                  </label>
                </div> <!-- ./checkbox -->
              </div> <!-- ./column -->
            </div> <!-- ./row -->
          </form>
          <hr>
          <h5>Role Assigned:
            @foreach ($user->roles as $role)
              <a href="/admin/roles/{{ $role->id }}">
                <strong>
                  {{ $role->name }}
                </strong>
              </a>
              @if (!$loop->last)
                  |
              @endif
            @endforeach
          </h5>
          <hr>
          <h5>Change Password</h5>
          @if ($user->isAdmin())
            <p class="text-muted">
              <small>This user is an admin, so their password can't be changed here. They can change it from their own profile.</small>
            </p>
          @else
            <form method="POST" action="/admin/users/{{ $user->id }}/password">
              {{ csrf_field() }}
              {{ method_field('PATCH') }}
              <div class="form-group{{ $errors->has('password') ? ' has-error' : '' }}">
                <label for="password">New Password</label>
                <input type="password" class="form-control" name="password" id="password"
                placeholder="Minimum 6 characters" autocomplete="new-password" required minlength="6">
                @if ($errors->has('password'))
                  <span class="help-block">
                    <strong>{{ $errors->first('password') }}</strong>
                  </span>
                @endif
              </div>
              <div class="form-group">
                <label for="password_confirmation">Confirm New Password</label>
                <input type="password" class="form-control" name="password_confirmation" id="password_confirmation"
                placeholder="Re-enter the new password" autocomplete="new-password" required minlength="6">
              </div>
              <button type="submit" class="btn btn-default">Set Password</button>
            </form>
          @endif
        </div> <!-- ./panel-body -->
      </div> <!-- ./panel -->
    </div> <!-- ./column -->
  </div> <!-- ./row -->
@endsection
