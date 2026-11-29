<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta id="token" name="csrf-token" value="{{ csrf_token() }}">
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

{{-- jQuery: still used by the map scripts and a few page scripts. --}}
<script src="https://code.jquery.com/jquery-3.2.1.min.js"
        integrity="sha256-hwg4gsxgFZhOsEEamdOYGBf13FyQuiTwlAQgxVSNgt4=" crossorigin="anonymous"></script>

<title>@yield('title')</title>

@yield('head')
</head>

<body class="min-h-screen bg-base-200 text-base-content">

@include('partials.tw.nav')

@yield('content')

<script src="/js/map-chooser.js?v=1"></script>
<script src="/js/tw-ui.js?v=1"></script>
@stack('scripts')
</body>
</html>
