@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Team')

@section('content')
  @include('ui.coming-soon', ['title' => 'Team', 'icon' => 'customer'])
@endsection
