@extends('sinichi::layout')
@section('title', 'Your medical profile')
@section('shell', 'shell--workspace')
@section('surface', 'workspace wizard')
@section('intro')
    <a class="inline-link" href="{{ route('dashboard') }}">@include('sinichi::shared.icon', ['icon' => 'arrow-left']) Back to dashboard</a>
    <h1 id="page-title">Your medical profile</h1>
    <p class="intro">This is the saved version of your profile. Last updated {{ $savedAt->format('d M Y') }}.</p>
@endsection
@section('content')
    @include('sinichi::patient.summary')
    <form class="form-actions" method="post" action="{{ route('profile.edit') }}">
        @csrf
        <button class="primary" type="submit">{{ $hasDraft ? 'Resume draft update' : 'Update profile' }}</button>
    </form>
@endsection
