@component('layouts.app', [
    'title' => $enrollment ? 'Мій план · '.$subject->title : $subject->title,
    'activeSubject' => $enrollment ? $subject : null,
    'plan' => $plan ?? null,
    'activeTopicId' => $topic->id ?? null,
    'activity' => $activity ?? null,
])
    <div class="space-y-4">
        <a href="{{ route('dashboard') }}" class="text-link inline-flex min-h-9 items-center gap-2 text-sm md:hidden" wire:navigate>
            <x-icon name="back" class="size-4" /> Усі предмети
        </a>

        @include('partials.plan-status')

        @if ($enrollment)
            @include('partials.student.my-plan')
        @else
            <section class="panel overflow-hidden" aria-labelledby="subject-title">
                <header class="paper-grid page-heading flex items-center gap-3 border-b border-line sm:gap-4">
                    <x-subject-icon :subject="$subject" class="size-14 sm:size-16" />
                    <h1 id="subject-title" class="min-w-0 wrap-anywhere">{{ $subject->title }}</h1>
                </header>

                <div class="p-4 sm:p-6">
                    <p class="max-w-2xl leading-relaxed wrap-anywhere whitespace-pre-line">{{ $subject->description }}</p>
                    <form method="POST" action="{{ route('subjects.enroll', $subject) }}" class="mt-5">
                        @csrf
                        <x-button class="w-full sm:w-auto">Розпочати навчання <x-icon name="arrow" /></x-button>
                    </form>
                </div>
            </section>

            <section class="panel overflow-hidden" aria-labelledby="subject-plan-title">
                <h2 id="subject-plan-title" class="border-b border-line px-4 py-4 sm:px-6">Навчальний план</h2>

                @if ($previewTopics->isEmpty())
                    <p class="px-4 py-4 text-sm text-muted sm:px-6">У плані ще немає матеріалів</p>
                @else
                    <table class="w-full text-sm" aria-labelledby="subject-plan-title">
                        <thead class="border-b border-line bg-paper text-muted">
                            <tr>
                                <th scope="col" class="w-full px-4 py-3 text-left sm:px-6">Тема</th>
                                <th scope="col" class="px-3 py-3 text-center">Теорія</th>
                                <th scope="col" class="px-3 py-3 text-center">Практика</th>
                                <th scope="col" class="px-3 py-3 text-center sm:px-6">Тест</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($previewTopics as $topic)
                                <tr>
                                    <th scope="row" class="wrap-anywhere px-4 py-3 text-left font-semibold sm:px-6">{{ $topic->title }}</th>
                                    <td class="px-3 py-3 text-center">{{ $topic->theory_count }}</td>
                                    <td class="px-3 py-3 text-center">{{ $topic->practice_count }}</td>
                                    <td class="px-3 py-3 text-center sm:px-6">{{ $topic->test_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-line bg-ink-soft font-semibold text-ink">
                            <tr>
                                <th scope="row" class="px-4 py-3 text-left sm:px-6">Усього</th>
                                <td class="px-3 py-3 text-center">{{ $previewTopics->sum('theory_count') }}</td>
                                <td class="px-3 py-3 text-center">{{ $previewTopics->sum('practice_count') }}</td>
                                <td class="px-3 py-3 text-center sm:px-6">{{ $previewTopics->sum('test_count') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                @endif
            </section>
        @endif
    </div>
@endcomponent
