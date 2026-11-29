{{-- Uses the same activity item views as the activity (home) page. --}}
	<ul class="list-group">
		@foreach($activityItems as $event)
			<li class="list-group-item">

				@php
					$viewName = 'home.activity_feed.types.' . 
					formatActivityModelName($event->description, $event->subject_type);
				@endphp

				{{-- One bad activity item (e.g. its record was deleted) must not break the whole page. --}}
				@php
					$itemHtml = null;
					if (View::exists($viewName)) {
						try {
							$itemHtml = view($viewName, ['event' => $event])->render();
						} catch (\Throwable $e) {
							Log::warning('Could not show activity item ' . $event->id . ': ' . $e->getMessage());
						}
					}
				@endphp

				@if ($itemHtml !== null)
					{!! $itemHtml !!}
				@else
					<small class="text-muted">
						{{ $event->created_at->diffForHumans() }} &middot;
						{{ $event->causer ? $event->causer->first_name : 'Someone' }}
						{{ $event->description }} a {{ strtolower(str_replace('App\\', '', $event->subject_type)) }}
						that is no longer available
					</small>
				@endif

			</li>
		@endforeach
	</ul>