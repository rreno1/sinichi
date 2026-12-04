@extends('sinichi::layout')
@section('title', 'Medical profile')
@section('shell', 'shell--workspace')
@section('surface', 'workspace wizard')
@section('intro')
    <p class="kicker">Medical profile <span aria-hidden="true">·</span> Step {{ $step }} of {{ count($steps) }}</p>
    <h1 id="page-title">{{ $steps[$step] }}</h1>
    <p class="intro">
        @if ($step === 1)
            Start with the basics. An emergency contact is optional, and adding one does not notify them.
        @elseif ($step === 2)
            Add information that may help with your care. Leave fields blank, or enter “None” or “Not sure” where appropriate.
        @else
            Check your answers before saving your profile. You can update it later.
        @endif
    </p>
    <ol class="steps" aria-label="Medical profile steps">
        @foreach ($steps as $number => $title)
            <li @if ($number === $step) aria-current="step" @endif>
                @if ($number < $step)
                    <a class="step-item" href="{{ route('onboarding.step', $number) }}">
                        <span class="step-number" aria-hidden="true">@include('sinichi::shared.icon', ['icon' => 'check'])</span>
                        <span>{{ $title }}</span>
                    </a>
                @else
                    <span class="step-item"><span class="step-number" aria-hidden="true">{{ $number }}</span><span>{{ $title }}</span></span>
                @endif
            </li>
        @endforeach
    </ol>
    @if ($fieldErrors->any())
        <div class="errors" role="alert">
            <p>Check the following and try again:</p>
            <ul>
                @foreach ($fieldErrors->messages() as $field => $messages)
                    @foreach ($messages as $message)
                        <li>
                            @if ($step < 3)
                                <a href="#{{ $field }}">{{ $message }}</a>
                            @else
                                <a href="{{ route('onboarding.step', isset($fields[1][$field]) ? 1 : 2) }}">{{ $message }}</a>
                            @endif
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif
@endsection
@section('content')
    @if ($step === 3)
        @include('sinichi::patient.summary')
    @endif

    <form class="fields" method="post" action="{{ route('onboarding.save', $step) }}">
        @csrf
        <input type="hidden" name="revision" value="{{ $revision }}">
        @if ($step === 1)
            <p class="hint">Account name: {{ auth()->user()->name }}</p>
            <div class="profile-columns">
                <div>
                    <label for="birth_date">{{ $fields[1]['birth_date'] }}</label>
                    <input id="birth_date" name="birth_date" type="date" min="1900-01-01" max="{{ now()->toDateString() }}"
                        value="{{ $data['birth_date'] ?? '' }}" aria-describedby="birth_date_hint"
                        @if ($fieldErrors->has('birth_date')) aria-invalid="true" @endif>
                    <p id="birth_date_hint" class="hint">Required before continuing.</p>
                </div>
                <div>
                    <label for="sex_at_birth">{{ $fields[1]['sex_at_birth'] }}</label>
                    <select id="sex_at_birth" name="sex_at_birth" @if ($fieldErrors->has('sex_at_birth')) aria-invalid="true" @endif>
                        <option value="">Not provided</option>
                        @foreach ($sexOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($data['sex_at_birth'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <fieldset class="fields contact-fields">
                <legend>Emergency contact (optional)</legend>
                @foreach (['emergency_name' => [100, 'text'], 'emergency_relationship' => [80, 'text'], 'emergency_phone' => [30, 'tel']] as $key => [$limit, $type])
                    <div>
                        <label for="{{ $key }}">{{ $fields[1][$key] }}</label>
                        <input id="{{ $key }}" name="{{ $key }}" type="{{ $type }}" maxlength="{{ $limit }}"
                            value="{{ $data[$key] ?? '' }}" @if ($fieldErrors->has($key)) aria-invalid="true" @endif>
                    </div>
                @endforeach
            </fieldset>
        @elseif ($step === 2)
            <div class="profile-columns">
                @foreach ($fields[2] as $key => $label)
                    <div>
                        <label for="{{ $key }}">{{ $label }}</label>
                        <textarea id="{{ $key }}" name="{{ $key }}" rows="3" maxlength="1200"
                            @if ($fieldErrors->has($key)) aria-invalid="true" @endif>{{ $data[$key] ?? '' }}</textarea>
                    </div>
                @endforeach
            </div>
        @endif
        <div class="form-actions">
            @if ($step === 3)
                <button class="primary" name="intent" value="finish" type="submit">Save profile</button>
            @else
                <button class="primary" name="intent" value="continue" type="submit">Continue @include('sinichi::shared.icon', ['icon' => 'arrow'])</button>
                <button class="quiet" name="intent" value="save" type="submit" formnovalidate>Save draft</button>
            @endif
        </div>
    </form>
@endsection
