<!DOCTYPE html>
<html lang="en">
<head>
@include('partials.tw.head')
<title>@yield('title', 'SSI-Extranet')</title>
</head>
{{-- Signed-out pages (login, password reset): a centred card, no navigation. --}}
<body class="grid min-h-screen place-items-center bg-base-200 px-4 py-10 text-base-content">
  <main class="w-full max-w-sm">
    <div class="mb-6 flex items-center justify-center gap-2">
      <span class="grid h-10 place-items-center rounded-lg border border-base-300 bg-white px-2">
        <img src="{{ versioned_asset('images/pb-mark.png') }}" alt="Pye-Barker" class="block h-6 w-auto" width="49" height="24">
      </span>
      <span class="text-xl font-semibold tracking-tight">SSI-Extranet</span>
    </div>
    <div class="rounded-box border border-base-300 bg-base-100 p-6 shadow-sm">
      <h1 class="mb-4 text-lg font-semibold">@yield('heading')</h1>
      @yield('content')
    </div>
    @yield('below')
  </main>
</body>
</html>
