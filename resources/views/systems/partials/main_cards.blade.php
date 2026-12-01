{{-- Components, Tests, Documents and Photos cards of the System page. --}}
@component('ui.card', ['title' => 'Components', 'icon' => 'component', 'count' => $componentCount, 'flush' => true])
  @slot('actions')
    @can('Attach Component')
      <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#attachComponentModal">
        @include('partials.icon', ['name' => 'plus']) Attach
      </button>
    @endcan
  @endslot
  <div class="px-4 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/60">Detection &amp; controls</div>
  @include('systems.partials.components_table', ['categoryIds' => $detectionCategories])
  @if ($system->getComponent(5)->count() > 0)
    <div class="border-t border-base-300 px-4 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/60">Renewable components</div>
    @include('systems.partials.components_table', ['categoryIds' => [5]])
  @endif
  @if ($system->getComponent(7)->count() > 0)
    <div class="border-t border-base-300 px-4 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/60">Agent tanks</div>
    @include('systems.partials.components_table', ['categoryIds' => [7]])
  @endif
@endcomponent

@component('ui.card', ['id' => 'tests', 'title' => 'Tests & Inspections', 'icon' => 'clipboard', 'count' => $system->tests()->count(), 'flush' => true])
  @slot('actions')
    @can('Create Test')
      <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addTestModal">
        @include('partials.icon', ['name' => 'plus']) Add Test
      </button>
    @endcan
  @endslot
  <div class="table-wrap">
    <table class="table table-sm">
      <thead>
        <tr><th>Date</th><th>Type</th><th>Result</th><th class="hidden sm:table-cell">Technician</th><th class="hidden md:table-cell">Added by</th></tr>
      </thead>
      <tbody>
        @forelse ($system->tests as $test)
          <tr class="hover:bg-base-200/60">
            <td class="whitespace-nowrap"><a href="{{ $test->path() }}" class="ssi-link font-medium">{{ $test->test_date->format('M j, Y') }}</a></td>
            <td>{{ $test->testType->name }}</td>
            <td>{{ $test->testResult->name }}</td>
            <td class="hidden sm:table-cell">{{ $test->technician->first_name }} {{ $test->technician->last_name }}</td>
            <td class="hidden md:table-cell">{{ $test->addedBy->first_name }} {{ $test->addedBy->last_name }}</td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-base-content/60">No tests yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endcomponent

@include('systems.partials.documents_panel')

@component('ui.card', ['id' => 'photos', 'title' => 'Photos', 'icon' => 'camera', 'count' => $photos->count()])
  @slot('actions')
    @can('Create System Photo')
      <button type="button" class="btn btn-sm" data-toggle="modal" data-target="#addSystemPhotoModal">
        @include('partials.icon', ['name' => 'plus']) Add Photo
      </button>
    @endcan
  @endslot
  @if ($photos->count())
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
      @foreach ($photos as $photo)
        @php $isPrimary = $photos->count() > 1 && $primaryPhoto && $photo->id === $primaryPhoto->id; @endphp
        <div class="flex flex-col gap-1">
          <a href="{{ $photo->pathToSystemPhoto() }}" class="group relative block aspect-[4/3] overflow-hidden rounded-lg border bg-base-200 {{ $isPrimary ? 'border-warning ring-2 ring-warning/40' : 'border-base-300' }}">
            <img src="{{ config('constants.PHOTO.thumbnail-url') }}{{ $photo->file_name }}.{{ $photo->ext }}"
                 alt="{{ $photo->caption }}" loading="lazy"
                 class="h-full w-full object-cover transition-transform group-hover:scale-[1.03]">
            @if ($isPrimary)
              <span class="badge badge-warning badge-sm absolute left-1.5 top-1.5 gap-1">
                @include('partials.icon', ['name' => 'star-fill', 'iconSize' => 11]) Primary
              </span>
            @endif
          </a>
          @if ($photo->caption)
            <span class="line-clamp-2 text-xs">{{ $photo->caption }}</span>
          @endif
          <span class="flex items-center justify-between gap-2 text-xs text-base-content/50">
            {{ $photo->getFilesize() }}
            @if ($photos->count() > 1 && ! $isPrimary)
              @can('Edit System')
                <form method="POST" action="/systems/photos/{{ $photo->id }}/primary">
                  {{ csrf_field() }}
                  {{ method_field('PUT') }}
                  <button type="submit" class="btn btn-ghost btn-xs gap-1 px-1.5 text-base-content/60"
                          title="Show this photo at the top of the page">
                    @include('partials.icon', ['name' => 'star', 'iconSize' => 12]) Make Primary
                  </button>
                </form>
              @endcan
            @endif
          </span>
        </div>
      @endforeach
    </div>
  @else
    <p class="text-sm text-base-content/60">No photos yet.</p>
  @endif
@endcomponent
