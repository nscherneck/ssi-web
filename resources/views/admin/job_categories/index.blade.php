@extends('admin.home')

@section('admin-title')
  Job Categories
@endsection

@section('admin-content')
  @include('ui.inline-create', ['action' => '/admin/jobcategories', 'name' => 'name', 'placeholder' => 'e.g. Installation', 'button' => 'Add Job Category'])

  @component('ui.card', ['flush' => true])
    @if ($categories->count())
      <div class="table-wrap">
        <table class="table table-sm">
          <thead>
            <tr><th>ID</th><th>Name</th><th class="text-right">Jobs</th><th></th></tr>
          </thead>
          <tbody>
            @foreach ($categories as $category)
              <tr class="hover:bg-base-200/60">
                <td class="num whitespace-nowrap text-base-content/70">{{ $category->number }}</td>
                <td class="min-w-48 font-medium">{{ $category->name }}</td>
                <td class="num pr-7 text-right">
                  @if ($category->jobs_count)
                    <a href="/jobs?category={{ $category->id }}&amp;status=any" class="ssi-link">{{ $category->jobs_count }}</a>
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
      <p class="p-4 text-sm text-base-content/60">No job categories yet. Add the first one above.</p>
    @endif
  @endcomponent

  @foreach ($categories as $category)
    @component('ui.modal', ['id' => 'renameCategory' . $category->id, 'title' => 'Rename Job Category'])
      <form action="/admin/jobcategories/{{ $category->id }}" method="POST" class="flex flex-col gap-3">
        {{ csrf_field() }}
        {{ method_field('PUT') }}
        @include('partials.tw.field', ['label' => 'Name', 'name' => 'name', 'value' => $category->name, 'required' => true, 'attrs' => 'autocomplete="off" maxlength="100"'])
        <div class="flex justify-end gap-2 pt-2">
          <button type="button" class="btn" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    @endcomponent
    @component('ui.confirm-delete', ['id' => 'deleteCategory' . $category->id, 'action' => '/admin/jobcategories/' . $category->id])
      This deletes the {{ $category->name }} category. A category that jobs still use can't be deleted.
    @endcomponent
  @endforeach
@endsection
