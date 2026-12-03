{{-- Components of $system in the given categories, in that order. Needs: $system, $categoryIds.
     Description and Category are cut to 20 characters (full text on hover). --}}
<div class="table-wrap">
  <table class="table table-sm">
    <thead>
      <tr>
        <th class="text-right">Qty</th><th>Name</th><th>Manufacturer</th><th>Model</th>
        <th class="hidden lg:table-cell">Description</th><th class="hidden sm:table-cell">Category</th><th></th>
      </tr>
    </thead>
    <tbody>
      @foreach ($categoryIds as $categoryId)
        @foreach ($system->getComponent($categoryId) as $component)
          <tr class="hover:bg-base-200/60">
            <td class="num text-right">{{ $component->pivot->quantity }}</td>
            <td>{{ $component->pivot->name }}</td>
            <td><a href="/manufacturer/{{ $component->manufacturer->id }}" class="ssi-link">{{ $component->manufacturer->name }}</a></td>
            <td><a href="{{ $component->path() }}" class="ssi-link font-medium">{{ $component->model }}</a></td>
            <td class="hidden whitespace-nowrap lg:table-cell" title="{{ $component->description }}">{{ \Illuminate\Support\Str::limit($component->description, 20) }}</td>
            <td class="hidden whitespace-nowrap sm:table-cell" title="{{ $component->componentCategory->name }}">{{ \Illuminate\Support\Str::limit($component->componentCategory->name, 20) }}</td>
            <td class="text-right">
              @can('Detach Component')
                <form action="/systems/{{ $system->id }}/component/{{ $component->pivot->id }}/detach" method="POST" accept-charset="UTF-8"
                      onsubmit="return confirm('Remove {{ addslashes($component->model) }} from this system?')">
                  {{ csrf_field() }}
                  <button type="submit" class="btn btn-ghost btn-xs btn-square text-base-content/50" title="Remove from system" aria-label="Remove {{ $component->model }}">
                    @include('partials.icon', ['name' => 'trash', 'iconSize' => 14])
                  </button>
                </form>
              @endcan
            </td>
          </tr>
        @endforeach
      @endforeach
    </tbody>
  </table>
</div>
