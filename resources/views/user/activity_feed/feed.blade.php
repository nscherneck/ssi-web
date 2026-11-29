{{-- Uses the same activity item views as the activity (home) page. --}}
	<ul class="list-group">
		@foreach($activityItems as $event)
			<li class="list-group-item">

				@php
					$viewName = 'home.activity_feed.types.' . 
					formatActivityModelName($event->description, $event->subject_type);
				@endphp

				@if (View::exists($viewName))
					@include($viewName)
				@endif

			</li>
		@endforeach
	</ul>