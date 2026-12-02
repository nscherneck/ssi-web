@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | New Contractor')

@section('content')
<main class="page">
  @include('partials.tw.flash', ['fieldErrors' => true])

  @component('ui.page-header', [
    'title' => 'New Contractor',
    'icon' => 'contractor',
    'subtitle' => 'Its ID (' . \App\Contractor::nextNumber() . ' or the next free one) is given when you save.',
    'crumbs' => ['Contractors' => '/contractors', 'New' => null],
  ])
  @endcomponent

  @component('ui.card')
    <form action="/contractors" method="POST" class="flex flex-col gap-4">
      {{ csrf_field() }}
      @include('contractors.partials.form')
      <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
        <a href="/contractors" class="btn">Cancel</a>
        <button type="submit" class="btn btn-primary">Create Contractor</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
