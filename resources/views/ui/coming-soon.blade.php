{{-- Placeholder for a section that isn't built yet. Needs: $title. Optional: $icon, $note. --}}
<main class="page">
  @component('ui.page-header', ['title' => $title, 'icon' => isset($icon) ? $icon : 'folder'])
  @endcomponent
  <div class="rounded-box border border-dashed border-base-300 bg-base-100 p-10 text-center">
    <p class="font-medium">This section isn't built yet.</p>
    <p class="mt-1 text-sm text-base-content/60">{{ isset($note) ? $note : 'Check back soon.' }}</p>
  </div>
</main>
