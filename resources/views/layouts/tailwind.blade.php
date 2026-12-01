<!DOCTYPE html>
<html lang="en">
<head>
@include('partials.tw.head')

{{-- jQuery: still used by the map scripts and a few page scripts. --}}
<script src="https://code.jquery.com/jquery-3.2.1.min.js"
        integrity="sha256-hwg4gsxgFZhOsEEamdOYGBf13FyQuiTwlAQgxVSNgt4=" crossorigin="anonymous"></script>

<title>@yield('title')</title>

@yield('head')
</head>

<body class="min-h-screen bg-base-200 text-base-content">

@include('partials.tw.nav')

@yield('content')

{{-- Dialogs pushed from inside panels and cards, so they sit outside any hidden section. --}}
@stack('modals')

<script src="{{ versioned_asset('js/map-chooser.js') }}"></script>
<script src="{{ versioned_asset('js/tw-ui.js') }}"></script>
<script src="{{ versioned_asset('js/photo-upload.js') }}"></script>
@stack('scripts')
</body>
</html>
