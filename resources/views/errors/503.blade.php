<!DOCTYPE html>
<html lang="en">
<head>
@include('partials.tw.head', ['noCsrf' => true]) {{-- error pages may render without a session --}}
<title>SSI-Extranet | Be right back.</title>
</head>
<body class="grid min-h-screen place-items-center bg-base-200 px-4 text-center text-base-content">
  <main>
    <p class="num text-6xl font-semibold text-base-content/30">503</p>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight">Be right back.</h1>
    <p class="mt-1 text-sm text-base-content/60">The site is down for a few minutes of maintenance.</p>
    <a href="/" class="btn btn-primary btn-sm mt-6">Go to the Activity Page</a>
  </main>
</body>
</html>
