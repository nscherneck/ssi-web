{{-- Recent Activity list, used on the activity page and the profile page. Needs: $activityItems. --}}
@if (count($activityItems))
  <ol>
    @foreach ($activityItems as $event)
      <li class="flex items-start gap-3 py-3 border-t border-base-300/60 first:border-t-0 first:pt-0">
        @include('home.feed.item', ['event' => $event])
      </li>
    @endforeach
  </ol>
@else
  <p class="text-sm text-base-content/60">No activity yet.</p>
@endif
