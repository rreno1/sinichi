<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" media="(prefers-color-scheme: light)" content="#E6FFF7">
    <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#04140F">
    <title>@yield('title') · Sinichi</title>
    <link rel="stylesheet" href="{{ asset('css/account.css') }}?v={{ filemtime(public_path('css/account.css')) }}">
    @auth
        <script defer src="{{ asset('js/navigation.js') }}?v={{ filemtime(public_path('js/navigation.js')) }}"></script>
    @endauth
</head>
<body>
    <a class="skip" href="#main">Skip to content</a>
    @include('sinichi::shared.navigation')
    @if (config('pilot.synthetic_only'))
        <aside class="frame pilot-notice" aria-label="Test preview notice">Test preview. Use fictional information only.</aside>
    @endif
    <main class="frame @yield('shell', 'shell--auth')" id="main" tabindex="-1">
        <section class="@yield('surface', 'card auth-card')" aria-labelledby="page-title">
            @yield('intro')
            @if (session('status'))
                <p class="status" role="status">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div class="errors" role="alert">
                    <p>Check the following and try again:</p>
                    <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </section>
    </main>
</body>
</html>
