@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Edit ' . $contractor->name)

@section('content')
<main class="page">
  @include('partials.tw.flash', ['fieldErrors' => true])

  @component('ui.page-header', [
    'title' => 'Edit ' . $contractor->name,
    'icon' => 'contractor',
    'crumbs' => ['Contractors' => '/contractors', $contractor->name => $contractor->path(), 'Edit' => null],
  ])
  @endcomponent

  @component('ui.card')
    <form action="{{ $contractor->path() }}" method="POST" class="flex flex-col gap-4">
      {{ csrf_field() }}
      {{ method_field('PUT') }}
      @include('contractors.partials.form')
      <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
        <a href="{{ $contractor->path() }}" class="btn">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
