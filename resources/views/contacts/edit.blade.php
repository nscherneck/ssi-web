@extends('layouts.tailwind')

@section('title', 'SSI-Extranet | Edit ' . $contact->full_name)

@section('content')
<main class="page">
  @include('partials.tw.flash', ['fieldErrors' => true])

  @component('ui.page-header', [
    'title' => 'Edit ' . $contact->full_name,
    'icon' => 'contact',
    'crumbs' => ['Contacts' => '/contacts', $contact->full_name => $contact->path(), 'Edit' => null],
  ])
  @endcomponent

  @component('ui.card')
    <form action="{{ $contact->path() }}" method="POST" class="flex flex-col gap-4">
      {{ csrf_field() }}
      {{ method_field('PUT') }}
      @include('contacts.partials.form')
      <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
        <a href="{{ $contact->path() }}" class="btn">Cancel</a>
        <button type="submit" class="btn btn-primary">Save</button>
      </div>
    </form>
  @endcomponent
</main>
@endsection
