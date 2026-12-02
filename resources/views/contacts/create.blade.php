@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | New Contact')

@section('content')
@php
  $ncCrumbs = ['Contacts' => '/contacts', 'New' => null];
  $ncSubtitle = 'Its ID (' . \App\Contact::nextNumber() . ' or the next free one) is given when you save.';
  if ($linkTo) {
    $ncCrumbs = [\App\Contact::linkLabel($linkTo) => $linkTo->path(), 'New Contact' => null];
    $ncSubtitle = 'It will be added to ' . \App\Contact::linkLabel($linkTo) . '.';
  }
@endphp
<main class="page">
  @include('partials.tw.flash', ['fieldErrors' => true])

  @component('ui.page-header', [
    'title' => 'New Contact',
    'icon' => 'contact',
    'subtitle' => $ncSubtitle,
    'crumbs' => $ncCrumbs,
  ])
  @endcomponent

  @component('ui.card')
    <form action="/contacts" method="POST" class="flex flex-col gap-4">
      {{ csrf_field() }}
      @if ($linkTo)
        <input type="hidden" name="link" value="{{ $linkType }}">
        <input type="hidden" name="link_id" value="{{ $linkTo->id }}">
      @endif
      @include('contacts.partials.form')
      <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
        <a href="{{ $linkTo ? $linkTo->path() : '/contacts' }}" class="btn">Cancel</a>
        <button type="submit" class="btn btn-primary">Create Contact</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
