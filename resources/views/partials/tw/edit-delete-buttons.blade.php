{{-- Edit / Delete buttons that open dialogs. Needs: $editPermission, $deletePermission,
     $editTarget, $deleteTarget (dialog ids, without #). Buttons are disabled without permission. --}}
<div class="flex gap-2">
  <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#{{ $editTarget }}"
          @cannot($editPermission) disabled @endcannot>
    @include('partials.icon', ['name' => 'edit']) Edit
  </button>
  <button type="button" class="btn btn-sm text-error" data-toggle="modal" data-target="#{{ $deleteTarget }}"
          @cannot($deletePermission) disabled @endcannot>
    @include('partials.icon', ['name' => 'trash']) Delete
  </button>
</div>
