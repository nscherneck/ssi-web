<span class="label label-primary">{{ $event->created_at->diffForHumans() }}</span>
<small>
{{ $event->causer->first_name }}
updated
@if($event->subject == null)
	a photo that has since been deleted
@elseif($event->subject->isComponentPhoto())
	a <strong><a href="{{ $event->subject->pagePath() }}">Photo</a></strong> for component

	<a href="{{ $event->subject->photoable->path() }}">
		{{ $event->subject->photoable->manufacturer ? $event->subject->photoable->manufacturer->name : '' }}
		{{ $event->subject->photoable->model }}
	</a>
@else
	a <strong><a href="{{ $event->subject->pathToSystemPhoto() }}">Photo</a></strong> for

	<a href="{{ $event->subject->photoable->site->customer->path() }}">
		{{ $event->subject->photoable->site->customer->name }}
	</a>

	{{ config('constants.SEPARATOR') }}

	<a href="{{ $event->subject->photoable->site->path() }}">
		{{ $event->subject->photoable->site->name }}
	</a>

	{{ env('ENTITY_SEPARATOR') }}

	<a href="{{ $event->subject->photoable->path() }}">
		{{ $event->subject->photoable->name }}
	</a>

@endif
</small>
