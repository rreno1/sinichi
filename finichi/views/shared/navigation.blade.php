<header class="frame site-header">
    <nav class="navbar" aria-label="Main navigation">
        <a class="brand" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" focusable="false"><path d="M10 4.5v11M4.5 10h11"></path></svg>
            </span>
            <span>Sinichi</span>
        </a>
        @auth
            <div class="nav-end">
                <a class="nav-link" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                <details class="account-menu" data-account-menu>
                    <summary class="account-toggle" aria-label="Profile menu">
                        <span class="avatar" aria-hidden="true">{{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="account-name" aria-hidden="true">{{ auth()->user()->name }}</span>
                        @include('sinichi::shared.icon', ['icon' => 'chevron'])
                    </summary>
                    <div class="account-panel">
                        <div class="account-panel-heading">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>Patient account</span>
                        </div>
                        <a class="menu-row menu-dashboard" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                            @include('sinichi::shared.icon', ['icon' => 'dashboard']) Dashboard
                        </a>
                        <a class="menu-row" href="{{ route('profile') }}" @if(request()->routeIs('profile')) aria-current="page" @endif>
                            @include('sinichi::shared.icon', ['icon' => 'user']) Medical profile
                        </a>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="menu-row" type="submit">
                                @include('sinichi::shared.icon', ['icon' => 'sign-out']) Sign out
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        @endauth
    </nav>
</header>
