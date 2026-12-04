@extends('sinichi::layout')
@section('title', 'Forgot password')
@section('intro')
    <h1 id="page-title">Reset your password</h1>
    <p class="intro">Enter your account email and check your inbox for the reset link.</p>
@endsection
@section('content')
    <form class="fields" method="post" action="{{ route('password.email') }}">
        @csrf
        <div><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="{{ old('email') }}" required @error('email') aria-invalid="true" @enderror></div>
        <button class="primary" type="submit">Send reset link</button>
    </form>
    <p class="links"><a href="{{ route('login') }}">Back to sign in</a></p>
@endsection
