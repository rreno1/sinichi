@extends('sinichi::layout')
@section('title', 'Sign in')
@section('intro')
    <h1 id="page-title">Sign in to Sinichi</h1>
    <p class="intro">Use your verified email address to access your patient account.</p>
@endsection
@section('content')
    <form class="fields" method="post" action="{{ route('login') }}">
        @csrf
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="{{ old('email') }}" required @error('email') aria-invalid="true" @enderror></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="primary" type="submit">Sign in</button>
    </form>
    @unless (config('pilot.synthetic_only'))
    <p class="links"><a href="{{ route('password.request') }}">Forgot password?</a> <a href="{{ route('register') }}">Create an account</a></p>
    @endunless
@endsection
