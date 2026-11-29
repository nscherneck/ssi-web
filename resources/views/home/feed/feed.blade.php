{{-- Recent Activity on the Tailwind activity page. (The Bootstrap profile page still uses
     user.activity_feed, which reuses home.activity_feed.types.) Needs: $activityItems. --}}
@if (count($activityItems))
  <ol class="rounded-box border border-base-300 bg-base-100 shadow-xs">
    @foreach ($activityItems as $event)
      <li class="flex items-start gap-3 px-4 py-3 border-t border-base-300 first:border-t-0">
        @include('home.feed.item', ['event' => $event])
      </li>
    @endforeach
  </ol>
@else
  <div class="rounded-box border border-base-300 bg-base-100 p-5 text-sm text-base-content/60">No activity yet.</div>
@endif
