{{-- One Recent Activity row: "<when> Nathan created a system" then the record's trail
     (Customer › Site › System › Test). Needs: $event (a Spatie activity).
     Everything that can fail (a related record was deleted) runs inside the try below, so one
     bad item shows a short fallback instead of breaking the page. Don't render a nested view
     with ->render() for this: when it throws, Laravel clears the page's sections. --}}
@php
  $itemFailed = false;
  try {
  $verb = $event->description;
  $type = strtolower(str_replace('App\\', '', $event->subject_type));
  $subject = $event->subject;
  $who = $event->causer ? $event->causer->first_name : 'Someone';
  $nouns = ['workorder' => 'work order'];
  $noun = isset($nouns[$type]) ? $nouns[$type] : $type;
  $badges = ['created' => 'badge-success', 'updated' => 'badge-info', 'deleted' => 'badge-error'];
  $badge = isset($badges[$verb]) ? $badges[$verb] : 'badge-ghost';

  $trail = [];      // [label, url] pairs, outermost first
  $thumb = null;    // photo thumbnail [src, href, alt]
  $object = '';     // words after the verb

  $notesChanged = $verb === 'updated'
    && data_get($event->properties, 'old') !== null
    && data_get($event->properties, 'attributes.notes') != data_get($event->properties, 'old.notes');

  if ($type === 'user') {
    $object = '';
  } elseif ($subject === null) {
    $object = $verb === 'deleted' ? 'a ' . $noun : 'a ' . $noun . ' that has since been deleted';
    if ($type === 'contact') {
      // Contacts are gone for good once deleted; name them from the logged attributes.
      $goneName = trim(data_get($event->properties, 'attributes.first_name', data_get($event->properties, 'old.first_name')) . ' ' . data_get($event->properties, 'attributes.last_name', data_get($event->properties, 'old.last_name')));
      if ($goneName !== '') {
        $object .= ' (' . $goneName . ')';
      }
    }
  } else {
    $object = ($notesChanged ? 'the notes for ' : '') . 'a ' . $noun;

    $siteTrail = function ($site) {
      $t = [];
      if ($site->customer) { $t[] = [$site->customer->name, $site->customer->path()]; }
      $t[] = [$site->name, $site->path()];
      return $t;
    };

    if ($verb === 'deleted') {
      // The record may be half gone: only link the record itself.
      if ($type === 'test') {
        $trail[] = [$subject->testType->name . ' – ' . $subject->formatted_test_date, $subject->path()];
      } elseif ($type === 'workorder') {
        $trail[] = [$subject->number, $subject->path()];
      } elseif ($type === 'job') {
        $trail[] = ['Job ' . $subject->job_number, $subject->path()];
      } elseif ($type === 'contact') {
        $trail[] = [$subject->full_name, $subject->path()];
      } elseif ($type !== 'photo') {
        $trail[] = [$subject->name, $subject->path()];
      }
    } elseif ($type === 'customer') {
      $trail[] = [$subject->name, $subject->path()];
    } elseif ($type === 'contact') {
      $trail[] = [$subject->full_name, $subject->path()];
    } elseif ($type === 'site') {
      $trail = $siteTrail($subject);
    } elseif ($type === 'system') {
      $trail = array_merge($siteTrail($subject->site), [[$subject->name, $subject->path()]]);
    } elseif ($type === 'test') {
      $system = $subject->system;
      $trail = array_merge($siteTrail($system->site), [
        [$system->name, $system->path()],
        [$subject->testType->name . ' – ' . $subject->formatted_test_date, $subject->path()],
      ]);
    } elseif ($type === 'workorder') {
      $trail = array_merge($siteTrail($subject->site), [[$subject->number, $subject->path()]]);
      $newStatus = data_get($event->properties, 'attributes.status');
      if ($verb === 'updated' && $newStatus) {
        $object = 'a work order to ' . $newStatus;
        $verb = 'set';
      }
    } elseif ($type === 'job') {
      $trail = array_merge($siteTrail($subject->site), [['Job ' . $subject->job_number, $subject->path()]]);
      $newStatus = data_get($event->properties, 'attributes.status');
      if ($verb === 'updated' && $newStatus) {
        $object = 'a job to ' . $newStatus;
        $verb = 'set';
      }
    } elseif ($type === 'photo') {
      $owner = $subject->photoable;
      if ($subject->isWorkOrderPhoto()) {
        $object = 'a photo on work order';
        $trail = array_merge($siteTrail($owner->site), [[$owner->number, $owner->path()]]);
      } elseif ($subject->isComponentPhoto()) {
        $object = 'a photo on component';
        $trail[] = [trim(($owner->manufacturer ? $owner->manufacturer->name : '') . ' ' . $owner->model), $owner->path()];
      } else {
        $object = 'a photo on';
        $trail = array_merge($siteTrail($owner->site), [[$owner->name, $owner->path()]]);
      }
      $thumb = [$subject->thumbnailUrl(), $subject->pagePath(), $subject->caption];
    }
  }
  } catch (\Throwable $e) {
    $itemFailed = true;
    Log::warning('Could not show activity item ' . $event->id . ': ' . $e->getMessage());
  }
@endphp
<span class="grid h-9 w-9 flex-none place-items-center rounded-full bg-base-300 text-xs font-semibold text-base-content/80" title="{{ $event->causer ? $event->causer->full_name : 'Someone' }}" aria-hidden="true">{{ $event->causer ? $event->causer->initials : '?' }}</span>
@if ($itemFailed)
<span class="text-sm text-base-content/60">
  {{ $event->created_at->diffForHumans() }} &middot;
  {{ $event->causer ? $event->causer->first_name : 'Someone' }}
  {{ $event->description }} a {{ strtolower(str_replace('App\\', '', $event->subject_type)) }}
  that is no longer available
</span>
@else
<div class="flex min-w-0 flex-1 flex-col gap-1">
  <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
    <span class="badge badge-soft badge-sm {{ $badge }} num whitespace-nowrap">{{ $event->created_at->diffForHumans() }}</span>
    <span class="text-sm"><strong class="font-semibold">{{ $who }}</strong> {{ $verb }} {{ $object }}</span>
  </div>
  @if (count($trail))
    <div class="trail text-sm">
      @foreach ($trail as $i => $crumb)
        <a href="{{ $crumb[1] }}" class="ssi-link {{ $i === count($trail) - 1 ? 'font-semibold' : '' }}">{{ $crumb[0] }}</a>
      @endforeach
    </div>
  @endif
</div>
@if ($thumb)
  <a href="{{ $thumb[1] }}" class="block h-14 w-20 flex-none overflow-hidden rounded-md border border-base-300 bg-base-200 sm:h-20 sm:w-28">
    <img src="{{ $thumb[0] }}" alt="{{ $thumb[2] }}" class="h-full w-full object-cover" loading="lazy">
  </a>
@endif
@endif
