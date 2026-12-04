<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>@yield('title') · Sinichi</title>
    <link rel="stylesheet" href="{{ asset('css/account.css') }}">
</head>
<body>
    <a class="skip" href="#main">Skip to content</a>
    <header class="site-header">
        <a class="brand" href="{{ url('/') }}">Sinichi</a>
        @auth
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="quiet" type="submit">Sign out</button>
            </form>
        @endauth
    </header>
    @if (config('pilot.synthetic_only'))
        <aside class="pilot-notice" aria-label="Test preview notice">Test preview. Use fictional information only.</aside>
    @endif
    <main class="@yield('shell', 'shell')" id="main">
        <section class="card" aria-labelledby="page-title">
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
