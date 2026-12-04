@extends('sinichi::layout')
@section('title', ($doctor ?? false) ? 'Doctor registration' : 'Create an account')
@section('intro')
    <h1 id="page-title">{{ ($doctor ?? false) ? 'Create your doctor account' : 'Create your account' }}</h1>
    <p class="intro">{{ ($doctor ?? false) ? 'Use the private invitation from the administrator. We’ll confirm your email before professional verification.' : 'Start with your name and email. We’ll send a code to confirm your address.' }}</p>
@endsection
@section('content')
    <form class="fields" method="post" action="{{ route(($doctor ?? false) ? 'doctor.register' : 'register') }}">
        @csrf
        @if ($doctor ?? false)
            <div><label for="invitation_token">Invitation code</label><input id="invitation_token" name="invitation_token" type="password" autocomplete="off" minlength="64" maxlength="64" required></div>
        @endif
        <div><label for="name">Full name</label><input id="name" name="name" autocomplete="name" maxlength="120" value="{{ old('name') }}" required @error('name') aria-invalid="true" @enderror></div>
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required @error('email') aria-invalid="true" @enderror></div>
        <div><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="15" required aria-describedby="password-hint" @error('password') aria-invalid="true" @enderror><p class="hint" id="password-hint">Use at least 15 characters. A short phrase works well.</p></div>
        <div><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="15" required></div>
        <button class="primary" type="submit">Send verification code</button>
    </form>
    <p class="links">Already have an account? <a href="{{ route(($doctor ?? false) ? 'doctor.login' : 'login') }}">Sign in</a></p>
@endsection
