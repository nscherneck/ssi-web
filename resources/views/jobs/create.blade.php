@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | New Job')

@section('content')
<main class="page">
  @include('partials.tw.flash')

  @component('ui.page-header', [
    'title' => 'New Job',
    'icon' => 'job',
    'crumbs' => ['Jobs' => '/jobs', 'New' => null],
  ])
  @endcomponent

  @component('ui.card')
    <form action="/jobs" method="POST" class="flex flex-col gap-4">
      {{ csrf_field() }}
      @include('jobs.partials.form')
      <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : '/jobs' }}" class="btn">Cancel</a>
        <button type="submit" class="btn btn-primary">Create Job</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
