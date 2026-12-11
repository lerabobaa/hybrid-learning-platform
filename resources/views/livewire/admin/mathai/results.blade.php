<div class="space-y-4">
    <header class="panel paper-grid page-heading flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1>Результати тестів</h1>
            <p class="mt-2 text-sm text-muted">Найкращий результат кожного учня за темами · пройшли хоча б один тест: {{ $testedCount }}</p>
        </div>

        <div class="flex w-full flex-wrap items-center gap-3 sm:w-auto">
            <label class="flex items-center gap-2 text-sm font-semibold">
                <input type="checkbox" wire:model.live="onlyTested" class="size-4 accent-[var(--color-ink)]">
                Лише з результатами
            </label>
            <div class="w-full sm:w-72">
                <label for="search" class="sr-only">Пошук учнів</label>
                <input id="search" type="search" wire:model.live.debounce.300ms="search" placeholder="Ім’я або електронна пошта" class="field">
            </div>
        </div>
    </header>

    <div class="panel overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-paper text-xs font-semibold text-muted">
                <tr>
                    <th scope="col" class="px-3 py-3 sm:px-5">Учень</th>
                    @foreach ($topics as $topic)
                        <th scope="col" class="px-3 py-3 sm:px-5">{{ $topic->title }}</th>
                    @endforeach
                    <th scope="col" class="px-3 py-3 sm:px-5"><span class="sr-only">Дії</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line" wire:loading.class="opacity-60">
                @forelse ($students as $student)
                    <tr wire:key="result-{{ $student->id }}">
                        <td class="px-3 py-3 sm:px-5">
                            <span class="font-semibold wrap-anywhere">{{ $student->name }}</span>
                            <span class="block text-xs wrap-anywhere text-muted">{{ $student->email }}</span>
                        </td>
                        @foreach ($topics as $topic)
                            @php
                                $topicAttempts = $attempts->get($student->id)?->get($topic->id);
                                $best = $topicAttempts?->sortByDesc(fn ($attempt) => $attempt->percentage())->first();
                            @endphp
                            <td class="px-3 py-3 whitespace-nowrap sm:px-5">
                                @if ($best)
                                    <span @class(['font-semibold tabular-nums', 'text-done' => $best->percentage() >= 80, 'text-error' => $best->percentage() < 50])>{{ $best->percentage() }}%</span>
                                    <span class="block text-xs text-muted">{{ $best->score }}/{{ $best->max_score }} · {{ trans_choice('mathai.attempts', $topicAttempts->count(), ['count' => $topicAttempts->count()]) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        @endforeach
                        <td class="px-3 py-3 text-right sm:px-5">
                            <a href="{{ route('admin.results.student', $student) }}" class="text-link" wire:navigate>Детально</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $topics->count() + 2 }}" class="px-5 py-10 text-center text-muted">
                            {{ trim($search) !== '' || $onlyTested ? 'За цими умовами учнів не знайдено.' : 'Реєстрацій поки немає.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $students->links('partials.pagination') }}
</div>
