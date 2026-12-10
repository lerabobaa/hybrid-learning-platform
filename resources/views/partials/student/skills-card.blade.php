{{-- Shown on desktop only, and only when the material has skills attached. --}}
@if ($skills->isNotEmpty())
    <section class="{{ $cardClass }} skills-card" aria-labelledby="skills-card-title">
        <h2 id="skills-card-title">Навички в фокусі</h2>
        <p class="skills-card-lead">{{ $lead }}</p>
        <ul class="skills-card-list">
            @foreach ($skills as $skill)
                <li>{{ $skill }}</li>
            @endforeach
        </ul>
    </section>
@endif
