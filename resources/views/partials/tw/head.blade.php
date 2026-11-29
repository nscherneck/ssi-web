{{-- Shared <head> tags for every Tailwind page: meta, theme bootstrap (no flash), icons, CSS. --}}
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
@if (empty($noCsrf))<meta id="token" name="csrf-token" value="{{ csrf_token() }}">@endif
<meta name="color-scheme" content="light dark">

{{-- Light / dark / system theme. Runs before the CSS so the page never flashes the wrong theme.
     Saved choice lives in localStorage 'ssi.theme': "light", "dark", or missing for the device setting. --}}
<script>
  (function () {
    try {
      var t = localStorage.getItem('ssi.theme');
      if (t === 'light') { document.documentElement.setAttribute('data-theme', 'ssi'); }
      if (t === 'dark') { document.documentElement.setAttribute('data-theme', 'ssi-dark'); }
    } catch (e) { /* storage blocked: follow the device */ }
  })();
</script>

<link rel="shortcut icon" href="{{ asset('images/favicon-32x32.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/favicon-57x57.png') }}"/>
<link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ @filemtime(public_path('css/tailwind.css')) }}">
