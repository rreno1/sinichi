@foreach ($fields as $number => $labels)
    <section class="profile-section" aria-labelledby="profile-section-{{ $number }}">
        <h2 id="profile-section-{{ $number }}">{{ $steps[$number] }}</h2>
        <dl class="profile-summary">
            @foreach ($labels as $key => $label)
                @php($value = $data[$key] ?? null)
                @php($display = $key === 'sex_at_birth' && $value !== null ? ($sexOptions[$value] ?? null) : $value)
                <div>
                    <dt>{{ $label }}</dt>
                    <dd>{{ $display ?? 'Not provided' }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
@endforeach
