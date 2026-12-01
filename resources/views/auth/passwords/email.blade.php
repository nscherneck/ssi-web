@extends('layouts.guest')

@section('title', 'SSI-Extranet | Reset Password')
@section('heading', 'Reset password')

@section('content')
@if (session('status'))
  <div role="alert" class="alert alert-success alert-soft mb-4 text-sm">{{ session('status') }}</div>
@endif
<form method="POST" action="{{ url('/password/email') }}" class="flex flex-col gap-4">
  {{ csrf_field() }}
  @include('partials.tw.field', ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'value' => old('email'), 'required' => true, 'attrs' => 'autocomplete="username" autofocus'])
  <button type="submit" class="btn btn-primary w-full">Send Reset Link</button>
</form>
@endsection

@section('below')
<p class="mt-4 text-center text-sm"><a href="{{ url('/login') }}" class="ssi-link">Back to log in</a></p>
@endsection
