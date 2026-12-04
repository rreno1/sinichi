@extends('sinichi::layout')
@section('title', 'Patient dashboard')
@section('shell', 'shell--workspace')
@section('surface', 'workspace')
@section('intro')
    <div class="workspace-heading">
        <div>
            <p class="kicker">Patient workspace</p>
            <h1 id="page-title">Dashboard</h1>
            <p class="intro">Start a consultation or find a record of a past visit.</p>
        </div>
    </div>
@endsection
@section('content')
    <section class="care" aria-labelledby="care-title">
        <h2 class="section-title" id="care-title">Consultations</h2>
        <div class="care-options">
            <section class="care-option care-option--featured" aria-labelledby="ondemand-title">
                <span class="care-icon">@include('sinichi::shared.icon', ['icon' => 'video'])</span>
                <h3 id="ondemand-title">On demand</h3>
                <p id="ondemand-info">Doctor matching isn’t available in this preview.</p>
                <button class="primary care-action" type="button" disabled aria-describedby="ondemand-info">
                    See a Doctor Now @include('sinichi::shared.icon', ['icon' => 'arrow'])
                </button>
            </section>
            <section class="care-option" aria-labelledby="scheduled-title">
                <span class="care-icon">@include('sinichi::shared.icon', ['icon' => 'calendar'])</span>
                <h3 id="scheduled-title">By appointment</h3>
                <p id="schedule-info">Premium scheduling isn’t available yet.</p>
                <button class="secondary care-action" type="button" disabled aria-describedby="schedule-info">
                    Schedule a Doctor @include('sinichi::shared.icon', ['icon' => 'arrow'])
                </button>
            </section>
        </div>
    </section>
    <section class="history" aria-labelledby="history-title">
        <h2 class="section-title" id="history-title">Consultation History</h2>
        <div class="empty-row">
            <span class="care-icon">@include('sinichi::shared.icon', ['icon' => 'history'])</span>
            <div>
                <h3>No consultations yet</h3>
                <p>Visit summaries and documents will appear here after your consultations.</p>
            </div>
        </div>
    </section>
@endsection
