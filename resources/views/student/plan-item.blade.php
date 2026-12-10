@php
    $itemUrl = route('subjects.theory.show', [$subject, $entry]);
    $planUrl = route('subjects.show', [$subject, 'topic' => $topic->id]);
    $nextUrl = $next ? route($next->showRouteName(), [$subject, $next]) : route('subjects.show', $subject);
    $isReview = $entry->completed_at || ($step && $current && ! $step->is($current));
    $reviewEndsAtPlan = $entry->completed_at && ! $following && ! $next;
    $button = $step?->button_label ?: ($following || $isReview ? 'Далі' : 'Завершити теорію');
    $reviewUrl = $following && ($entry->hasCompletedTheoryStep($following) || $following->is($current))
        ? route('subjects.theory.show', [$subject, $entry, 'step' => $following->id])
        : ($current ? $itemUrl : $nextUrl);
@endphp

@component('layouts.app', [
    'title' => $material->title,
    'activeSubject' => $subject,
    'activeTopicId' => $topic->id,
    'plan' => $plan,
])
    <div class="theory-page">
        <nav class="theory-breadcrumbs" aria-label="Шлях до матеріалу">
            <ol>
                <li><a href="{{ $planUrl }}" wire:navigate>Мій план</a></li>
                <li>{{ $topic->topic->title }}</li>
                <li aria-current="page">{{ $step ? 'Крок '.$step->position.' з '.$steps->count() : 'Теорія' }}</li>
            </ol>
            <span>≈ {{ $material->expected_minutes }} хв</span>
        </nav>

        <div class="theory-layout">
            <article class="theory-lesson" aria-labelledby="theory-title">
                <header class="theory-heading">
                    <p>Теорія · {{ $topic->topic->title }}</p>
                    <h1 id="theory-title">{{ $material->title }}</h1>
                </header>

                @if ($step && $step->title !== $material->title)
                    <h2 class="theory-step-title">{{ $step->title }}</h2>
                @endif

                @if ($step?->usesCustomCode())
                    <div data-theory-frame>
                        <script type="application/json" data-theory-code>{!! \Illuminate\Support\Js::encode([
                            'html' => $step->html, 'css' => $step->css, 'javascript' => $step->javascript, 'title' => $step->title,
                        ]) !!}</script>
                        <div data-theory-code-slot></div>
                    </div>
                @else
                    <div data-theory-math class="theory-content">
                        {!! $step?->html ?? $material->content !!}
                    </div>
                @endif

                <footer class="theory-footer"
                    @unless ($isReview)
                        data-theory-reader
                        @if ($step) data-theory-step="{{ $step->id }}" @endif
                        data-viewed-ms="{{ $entry->viewed_ms }}"
                        data-plan-url="{{ $planUrl }}"
                        data-track-url="{{ route('subjects.theory.track', [$subject, $entry]) }}"
                        data-complete-url="{{ route('subjects.theory.complete', [$subject, $entry]) }}"
                    @endunless>
                    @if ($entry->completed_at)
                        <p class="theory-completed"><x-icon name="check" /> Завершено</p>
                    @endif
                    <div class="theory-actions">
                        @if ($isReview)
                            <a href="{{ $reviewUrl }}" class="action action-primary" wire:navigate>{{ $reviewEndsAtPlan ? 'Повернутися до плану' : $button }}</a>
                        @else
                            <x-button type="button" data-complete>{{ $button }}</x-button>
                        @endif
                        @unless ($reviewEndsAtPlan)
                            <a href="{{ $planUrl }}" class="action action-secondary" wire:navigate>Повернутися до плану</a>
                        @endunless
                    </div>
                    @unless ($isReview)
                        <p data-reading-status class="text-sm text-error" role="status" hidden></p>
                        @unless ($step)
                            @include('partials.student.theory-reading-dialog')
                        @endunless
                    @endunless
                </footer>
            </article>

            <aside class="theory-rail" aria-label="Про урок">
                <section class="theory-card" aria-labelledby="theory-outline-title">
                    <h2 id="theory-outline-title">У цьому уроці</h2>
                    <ol class="theory-outline">
                        @forelse ($steps as $outlineStep)
                            @php
                                $active = $outlineStep->is($step);
                                $done = $entry->hasCompletedTheoryStep($outlineStep);
                            @endphp
                            <li @if ($active) aria-current="step" @endif data-status="{{ $active ? 'current' : ($done ? 'done' : 'pending') }}">
                                @if ($done && ! $active)
                                    <x-icon name="check" class="theory-outline-check" />
                                @else
                                    <span class="theory-outline-dot" aria-hidden="true"></span>
                                @endif
                                @if ($done && ! $active)
                                    <a href="{{ route('subjects.theory.show', [$subject, $entry, 'step' => $outlineStep->id]) }}" wire:navigate>
                                        <span class="sr-only">Завершено.</span> {{ $outlineStep->title }}
                                    </a>
                                @elseif (! $active && $outlineStep->is($current))
                                    <a href="{{ $itemUrl }}" wire:navigate>{{ $outlineStep->title }}</a>
                                @else
                                    <span>{{ $outlineStep->title }}</span>
                                @endif
                            </li>
                        @empty
                            <li aria-current="step" data-status="current"><span class="theory-outline-dot" aria-hidden="true"></span>{{ $material->title }}</li>
                        @endforelse
                    </ol>
                </section>

                @include('partials.student.skills-card', ['cardClass' => 'theory-card', 'lead' => 'Цей урок допоможе розвинути:'])

                @if (filled($step?->summary))
                    <section class="theory-card theory-recap paper-grid" aria-labelledby="theory-recap-title">
                        <h2 id="theory-recap-title">Коротко</h2>
                        <p>{{ $step->summary }}</p>
                    </section>
                @endif

                <section class="theory-card theory-upcoming" aria-labelledby="theory-upcoming-title">
                    <h2 id="theory-upcoming-title">{{ $upcoming->count() > 1 ? 'Далі в темі' : 'Наступний крок' }}</h2>
                    @if ($upcoming->isEmpty())
                        <p class="theory-upcoming-meta">Це останній матеріал теми.</p>
                    @else
                        <ol>
                            @foreach ($upcoming as $upcomingEntry)
                                <li>
                                    <p>{{ $upcomingEntry->item->title }}</p>
                                    <p class="theory-upcoming-meta">{{ $upcomingEntry->item->type->label() }} · ≈ {{ $upcomingEntry->item->expected_minutes }} хв</p>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </aside>
        </div>
    </div>
@endcomponent
