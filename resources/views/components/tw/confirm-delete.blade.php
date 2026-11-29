{{--
  "Are you sure?" dialog that sends a DELETE to $action.
  Usage: @component('components.tw.confirm-delete', ['id' => 'deleteSiteModal', 'action' => '/sites/1'])
           Note: You won't be able to delete a Site that contains Systems.
         @endcomponent
--}}
<dialog id="{{ $id }}" class="modal modal-bottom sm:modal-middle">
  <div class="modal-box text-center" style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px));">
    <div class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-full bg-error/10 text-error">
      @include('partials.icon', ['name' => 'warning', 'iconSize' => 24])
    </div>
    <h3 class="text-lg font-semibold">{{ isset($title) ? $title : 'Are you sure?' }}</h3>
    <div class="mt-2 text-sm text-base-content/70">{{ $slot }}</div>
    <form action="{{ $action }}" method="POST" accept-charset="UTF-8" class="mt-5 flex justify-center gap-2">
      {{ csrf_field() }}
      {{ method_field('DELETE') }}
      <button type="button" class="btn" data-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-error">Delete</button>
    </form>
  </div>
  <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>
