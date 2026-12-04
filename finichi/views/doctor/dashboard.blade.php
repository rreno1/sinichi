@extends('sinichi::layout')
@section('title', 'Doctor application')
@section('shell', 'shell--workspace')
@section('surface', 'workspace')
@section('intro')
    <div class="workspace-heading">
        <div>
            <p class="kicker">Doctor workspace</p>
            <h1 id="page-title">Doctor application</h1>
            <p class="intro">Your email is verified. Professional verification is required before you can consult.</p>
        </div>
    </div>
@endsection
@section('content')
    <section class="care" aria-labelledby="application-title">
        <h2 class="section-title" id="application-title">Application status</h2>
        <div class="empty-row">
            <div>
                <h3>Professional verification required</h3>
                <p>Credential submission and administrative review are not available in this build. Do not send medical credentials through unsecured channels.</p>
            </div>
        </div>
    </section>
    <section class="history" aria-labelledby="availability-title">
        <h2 class="section-title" id="availability-title">Consulting</h2>
        <p>Consultation access is locked until professional approval and onboarding are complete.</p>
        <button class="primary" type="button" disabled>Start Consulting</button>
    </section>
@endsection
