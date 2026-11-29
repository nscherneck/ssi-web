{{--
  Dialog for Tailwind pages. Open it with any button that has
  data-toggle="modal" data-target="#{id}" (handled by public/js/tw-ui.js).
  Usage:
    @component('components.tw.modal', ['id' => 'editSiteModal', 'title' => 'Edit Site'])
      ...form...
    @endcomponent
  Optional: 'wide' => true for a wider box.
--}}
<dialog id="{{ $id }}" class="modal modal-bottom sm:modal-middle">
  <div class="modal-box {{ !empty($wide) ? 'sm:max-w-2xl' : '' }} max-h-[90vh]"
       style="padding-bottom: calc(1.5rem + env(safe-area-inset-bottom, 0px));">
    <div class="mb-4 flex items-center justify-between gap-3">
      <h3 class="text-lg font-semibold">{{ $title }}</h3>
      <form method="dialog">
        <button class="btn btn-ghost btn-sm btn-square" aria-label="Close">@include('partials.icon', ['name' => 'close'])</button>
      </form>
    </div>
    {{ $slot }}
  </div>
  <form method="dialog" class="modal-backdrop"><button>close</button></form>
</dialog>
