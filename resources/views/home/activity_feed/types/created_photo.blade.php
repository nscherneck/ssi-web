<div class="row">
	<div class="col-lg-8">
		<span class="label label-success">{{ $event->created_at->diffForHumans() }}</span>
			<small>
			&nbsp;{{ $event->causer->first_name }}
			added
			@if ($event->subject == null)
				a photo that has since been deleted
			@elseif ($event->subject->isComponentPhoto())
				a photo to component
				<strong>
					<a href="{{ $event->subject->photoable->path() }}">
					{{ $event->subject->photoable->manufacturer ? $event->subject->photoable->manufacturer->name : '' }}
					{{ $event->subject->photoable->model }}
					</a>
				</strong>
			@else
				a photo to
				<strong>
					<a href="{{ $event->subject->photoable->site->customer->path() }}">
					{{ $event->subject->photoable->site->customer->name }}
					</a>
				</strong>
				{{ config('constants.SEPARATOR') }}
				<strong>
					<a href="{{ $event->subject->photoable->site->path() }}">
					{{ $event->subject->photoable->site->name }}
					</a>
				</strong>
				{{ config('constants.SEPARATOR') }}
				<strong>
					<a href="{{ $event->subject->photoable->path() }}">
					{{ $event->subject->photoable->name }}
					</a>
				</strong>
			@endif
			</small>
	</div>
	@if ($event->subject != null)
	<div class="col-lg-4 right-justify">
		<a href="{{ $event->subject->pagePath() }}">
			<img src="{{ $event->subject->thumbnailUrl() }}"
			alt="{{ $event->subject->caption }}"
			width="150"
			height="auto"
			/>
		</a>
	</div>
	@endif
</div>
