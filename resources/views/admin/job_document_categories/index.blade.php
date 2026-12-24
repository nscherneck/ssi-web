@extends('admin.home')

@section('admin-title')
  Job Document Categories
@endsection

@section('admin-content')
  @include('ui.inline-create', ['action' => '/admin/jobdocumentcategories', 'name' => 'name', 'placeholder' => 'e.g. Permit', 'button' => 'Add Category'])

  @component('ui.card', ['flush' => true])
    @if ($categories->count())
      <div class="table-wrap">
        <table class="table table-sm">
          <thead>
            <tr><th>Name</th><th class="text-right">Documents</th><th></th></tr>
          </thead>
          <tbody>
            @foreach ($categories as $category)
              <tr class="hover:bg-base-200/60">
                <td class="min-w-48 font-medium">{{ $category->name }}</td>
                <td class="num pr-7 text-right">
                  @if ($category->documents_count)
                    {{ $category->documents_count }}
                  @else
                    <span class="text-base-content/40">0</span>
                  @endif
                </td>
                <td class="whitespace-nowrap text-right">
                  <button type="button" class="btn btn-ghost btn-xs" data-toggle="modal" data-target="#renameCategory{{ $category->id }}">
                    @include('partials.icon', ['name' => 'edit', 'iconSize' => 12]) Rename
                  </button>
                  <button type="button" class="btn btn-ghost btn-xs text-error" data-toggle="modal" data-target="#deleteCategory{{ $category->id }}">
                    @include('partials.icon', ['name' => 'trash', 'iconSize' => 12]) Delete
                  </button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <p class="p-4 text-sm text-base-content/60">No job document categories yet. Add the first one above.</p>
    @endif
  @endcomponent

  @foreach ($categories as $category)
    @component('ui.modal', ['id' => 'renameCategory' . $category->id, 'title' => 'Rename Job Document Category'])
      <form action="/admin/jobdocumentcategories/{{ $category->id }}" method="POST" class="flex flex-col gap-3">
        {{ csrf_field() }}
        {{ method_field('PUT') }}
        @include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'value' => $category->name, 'required' => true, 'attrs' => 'autocomplete="off" maxlength="100"'])
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    @endcomponent
    @component('ui.confirm-delete', ['id' => 'deleteCategory' . $category->id, 'action' => '/admin/jobdocumentcategories/' . $category->id])
      This deletes the {{ $category->name }} category. A category that documents still use can't be deleted.
    @endcomponent
  @endforeach
@endsection
