@component('layouts.admin', ['title' => 'План учня · '.$subject->title])
    <div class="space-y-4">
        <a class="text-link inline-flex items-center gap-2 text-sm" href="{{ route('admin.subjects.plan', $subject) }}" wire:navigate>
            <x-icon name="back" class="size-4" /> Навчальний план предмета
        </a>

        <header class="panel paper-grid page-heading">
            <p class="eyebrow mb-1">{{ $subject->title }}</p>
            <h1 class="wrap-anywhere">План учня · {{ $enrollment->user->name }}</h1>
            <p class="mt-2 text-sm wrap-anywhere text-muted">{{ $enrollment->user->email }} · {{ $enrollment->started_at->isoFormat('D MMMM YYYY') }}</p>
        </header>

        @include('partials.plan-status')

        @forelse ($topics as $topic)
            <section class="panel overflow-hidden" aria-labelledby="topic-{{ $topic->id }}">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line p-4 sm:px-5">
                    <h2 id="topic-{{ $topic->id }}" class="wrap-anywhere">{{ $topic->topic->title }}</h2>
                    <form class="flex flex-wrap items-end gap-2" method="POST" action="{{ route('admin.subjects.enrollments.topics.update', [$subject, $enrollment, $topic]) }}">
                        @csrf
                        @method('PATCH')
                        <label class="w-24 text-sm font-semibold">
                            Позиція теми
                            <input class="field mt-1" type="number" name="position" min="1" max="{{ $topics->count() }}" value="{{ $topic->position }}" required>
                        </label>
                        <x-button variant="secondary">Зберегти тему</x-button>
                    </form>
                </div>
                <ul class="divide-y divide-line">
                    @forelse ($topic->items as $entry)
                        <li @class([
                            'flex flex-wrap items-center justify-between gap-3 p-4 sm:px-5',
                            'bg-paper text-muted grayscale' => ! $entry->item->is_visible,
                        ])>
                            <div class="min-w-0">
                                <h3 class="wrap-anywhere">{{ $entry->item->title }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted">
                                    <x-plan-item-type :type="$entry->item->type" />
                                    <span>{{ $entry->item->expected_minutes }} хв · {{ $entry->item->is_visible ? 'Видимий' : 'Прихований' }}
                                        @if ($entry->item->is_final_test) · Підсумковий @endif
                                        @if ($entry->completed_at) · Завершено @endif
                                        @if ($testsAvailable && ($testAttempt = $entry->latestTestAttempt))
                                            · Повторних спроб: {{ $testAttempt->number - 1 }}
                                            @if ($testAttempt->finished_at)
                                                · {{ $testAttempt->score }}/{{ $testAttempt->max_score }}
                                            @else
                                                · Спроба триває
                                            @endif
                                        @endif
                                    </span>
                                </div>
                            </div>
                            <form class="flex w-full flex-wrap items-end gap-2 lg:w-auto" method="POST"
                                action="{{ route('admin.subjects.enrollments.items.update', [$subject, $enrollment, $entry]) }}" aria-label="{{ $entry->item->title }}">
                                @csrf
                                @method('PATCH')
                                <label class="min-w-32 max-w-64 flex-1 text-sm font-semibold">
                                    Тема
                                    <select class="field mt-1" name="topic">
                                        @foreach ($topics as $option)
                                            <option value="{{ $option->id }}" @selected($option->is($topic))>{{ $option->topic->title }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="w-20 text-sm font-semibold">
                                    Позиція
                                    <input class="field mt-1" type="number" name="position" min="1" value="{{ $entry->position }}" required>
                                </label>
                                <x-button variant="secondary">Зберегти</x-button>
                            </form>
                        </li>
                    @empty
                        <li class="p-4 text-sm text-muted sm:px-5">У темі немає матеріалів.</li>
                    @endforelse
                </ul>
            </section>
        @empty
            <p class="panel p-5 text-sm text-muted">У плані ще немає матеріалів.</p>
        @endforelse
    </div>
@endcomponent
