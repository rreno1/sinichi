@extends('sinichi::layout')
@section('title', 'Verify your email')
@section('intro')
    <h1 id="page-title">Check your email</h1>
    <p class="intro" id="code-help">Enter the six-digit code sent to your email. It expires after ten minutes. Keep this browser open while you check your inbox.</p>
@endsection
@section('content')
    <form class="fields" method="post" action="{{ route(($doctor ?? false) ? 'doctor.verify.confirm' : 'verify.confirm') }}">
        @csrf
        <div><label for="code">Verification code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" aria-describedby="code-help" required @error('code') aria-invalid="true" @enderror></div>
        <button class="primary" type="submit">Verify email</button>
    </form>
    <div class="links">
        <form method="post" action="{{ route(($doctor ?? false) ? 'doctor.verify.resend' : 'verify.resend') }}">
            @csrf
            <button class="quiet" type="submit">Send a new code</button>
        </form>
        <a href="{{ route(($doctor ?? false) ? 'doctor.register' : 'register') }}">Start over</a>
    </div>
@endsection
