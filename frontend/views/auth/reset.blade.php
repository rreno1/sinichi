@extends('sinichi::layout')
@section('title', 'Choose a new password')
@section('intro')
    <h1 id="page-title">Choose a new password</h1>
    <p class="intro">You’ll sign in again after saving your new password.</p>
@endsection
@section('content')
    <form class="fields" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="{{ old('email', $email) }}" required @error('email') aria-invalid="true" @enderror></div>
        <div><label for="password">New password</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="15" required aria-describedby="password-hint" @error('password') aria-invalid="true" @enderror><p class="hint" id="password-hint">Use at least 15 characters.</p></div>
        <div><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="15" required></div>
        <button class="primary" type="submit">Save new password</button>
    </form>
    <p class="links"><a href="{{ route('password.request') }}">Request another link</a></p>
@endsection
