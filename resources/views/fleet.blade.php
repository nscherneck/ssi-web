@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Fleet')

@section('content')
  @include('ui.coming-soon', ['title' => 'Fleet', 'icon' => 'car'])
@endsection
