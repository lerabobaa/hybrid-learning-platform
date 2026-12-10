@php
    $featuredTopics = $plan->navigationTopics();
    $otherTopics = $plan->topics->whereNotIn('id', $featuredTopics->pluck('id'));
    $planUrl = route('subjects.show', $activeSubject);
    $onPlan = request()->routeIs('subjects.show');
    $progressUrl = route('subjects.progress', [$activeSubject, 'topic' => $activeTopicId ?? null]);
@endphp

<nav class="my-plan-menu" aria-label="Теми предмета">
    <x-nav-link :href="$planUrl" :active="$onPlan" icon="plan">План</x-nav-link>
    <x-nav-link :href="$progressUrl" :active="request()->routeIs('subjects.progress')" icon="chart">Прогрес</x-nav-link>

    @if ($featuredTopics->isNotEmpty())
        <div class="my-plan-menu-topics">
            <p class="my-plan-menu-label">Теми</p>
            <ul>
                @foreach ($featuredTopics as $navigationTopic)
                    @include('partials.student.plan-topic-link')
                @endforeach
            </ul>
            @if ($otherTopics->isNotEmpty())
                <details @if ($otherTopics->contains('id', $activeTopicId ?? null)) open @endif>
                    <summary class="my-plan-menu-more">Більше тем</summary>
                    <ul>
                        @foreach ($otherTopics as $navigationTopic)
                            @include('partials.student.plan-topic-link')
                        @endforeach
                    </ul>
                </details>
            @endif
        </div>
    @endif

    <button type="button" x-data x-on:click="document.getElementById('plan-reset-dialog').showModal()"
        aria-haspopup="dialog" aria-controls="plan-reset-dialog" class="my-plan-menu-reset">
        Скинути план
    </button>
</nav>
