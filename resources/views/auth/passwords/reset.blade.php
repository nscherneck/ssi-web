@extends('layouts.guest')

@section('title', 'SSI-Extranet | Reset Password')
@section('heading', 'Choose a new password')

@section('content')
<form method="POST" action="{{ url('/password/reset') }}" class="flex flex-col gap-4">
  {{ csrf_field() }}
  <input type="hidden" name="token" value="{{ $token }}">
  @include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'value' => isset($email) && $email ? $email : old('email'), 'required' => true, 'attrs' => 'autocomplete="username"'])
  @include('partials.tw.field', ['label' => 'New password', 'name' => 'password', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" autofocus'])
  @include('partials.tw.field', ['label' => 'Confirm new password', 'name' => 'password_confirmation', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"'])
  <button type="submit" class="btn btn-primary w-full">Reset password</button>
</form>
@endsection
