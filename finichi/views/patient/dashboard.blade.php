@extends('sinichi::layout')
@section('title', 'Patient dashboard')
@section('shell', 'shell shell--workspace')
@section('intro')
    <div class="workspace-heading">
        <div>
            <p class="kicker">Patient workspace</p>
            <h1 id="page-title">Dashboard</h1>
            <p class="intro">Find consultation options and your past visits here.</p>
        </div>
        <a class="inline-link" href="{{ route('profile') }}">Your medical profile</a>
    </div>
@endsection
@section('content')
    <div class="service-cards" aria-label="Consultation options">
        <section class="profile-section">
            <h2>On-demand consultations</h2>
            <p class="intro" id="ondemand-info">Doctor matching is not available in this version.</p>
            <button class="primary" type="button" disabled aria-describedby="ondemand-info">See a Doctor Now</button>
        </section>
        <section class="profile-section">
            <h2>Scheduled consultations</h2>
            <p class="intro" id="schedule-info">Premium scheduling is not available yet.</p>
            <button class="primary" type="button" disabled aria-describedby="schedule-info">Schedule a Doctor</button>
        </section>
    </div>
    <section class="profile-section" aria-labelledby="history-title">
        <h2 id="history-title">Consultation History</h2>
        <p class="intro">No consultations yet. Visit summaries and issued documents will appear here when consultations are available.</p>
    </section>
@endsection
