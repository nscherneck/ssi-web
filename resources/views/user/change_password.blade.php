@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Change Password')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'Change Password',
    'icon' => 'shield',
    'crumbs' => ['Profile' => '/profile', 'Change Password' => null],
  ])
  @endcomponent

  <div class="w-full max-w-md">
    @component('ui.card')
      <form method="POST" action="/changepassword" class="flex flex-col gap-3">
        {{ csrf_field() }}
        @include('partials.tw.field', ['label' => 'Current Password', 'name' => 'password', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="current-password"'])
        @include('partials.tw.field', ['label' => 'New Password', 'name' => 'new_password', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"'])
        @include('partials.tw.field', ['label' => 'Confirm New Password', 'name' => 'new_password_confirmation', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"'])
        <div class="flex justify-end pt-1"><button type="submit" class="btn btn-primary">Change Password</button></div>
      </form>
    @endcomponent
  </div>
</main>
@endsection
