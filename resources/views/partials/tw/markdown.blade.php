{{-- Text typed by a user, shown as Markdown (App\Support\Markdown: raw HTML escaped, unsafe
     links dropped, line breaks kept). Needs: $text. Optional: $class (extra classes). --}}
<div class="md {{ $class ?? '' }}">{!! \App\Support\Markdown::toHtml($text) !!}</div>
