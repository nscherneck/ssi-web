@extends('layouts.guest')

@section('title', 'SSI-Extranet | Log in')
@section('heading', 'Log in')

@section('content')
<form method="POST" action="{{ url('/login') }}" class="flex flex-col gap-4">
  {{ csrf_field() }}
  @include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'value' => old('email'), 'required' => true, 'attrs' => 'autocomplete="username" autofocus'])
  @include('partials.tw.field', ['label' => 'Password', 'name' => 'password', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"'])
  <label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="remember" class="checkbox checkbox-sm"> Remember me
  </label>
  <button type="submit" class="btn btn-primary w-full">Log In</button>
</form>
@endsection

@section('below')
<p class="mt-4 text-center text-sm"><a href="{{ url('/password/reset') }}" class="ssi-link">Forgot your password?</a></p>
@endsection
