<div class="space-y-4">
    <header class="panel paper-grid page-heading">
        <h1>Огляд</h1>
        <p class="mt-2 text-sm text-muted">Статистика реєстрацій учнів.</p>
    </header>

    <dl class="grid gap-3 sm:grid-cols-3">
        @foreach ([
            'Зареєстровані учні' => $totalStudents,
            'За останні 7 днів' => $newThisWeek,
            'Сьогодні' => $newToday,
        ] as $label => $value)
            <div class="panel p-4">
                <dt class="text-sm text-muted">{{ $label }}</dt>
                <dd class="mt-1 font-heading text-3xl font-bold tabular-nums">{{ number_format($value, 0, ',', ' ') }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="panel">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-4 py-3.5 sm:px-5">
            <h2>Останні реєстрації</h2>
            <a href="{{ route('admin.students') }}" class="text-link text-sm" wire:navigate>Усі учні</a>
        </div>

        <ul class="divide-y divide-line">
            @forelse ($recentStudents as $student)
                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-3 text-sm sm:px-5">
                    <div class="min-w-0">
                        <p class="font-semibold wrap-anywhere">{{ $student->name }}</p>
                        <p class="text-muted wrap-anywhere">{{ $student->email }}</p>
                    </div>
                    <time class="shrink-0 text-xs text-muted" datetime="{{ $student->created_at->toIso8601String() }}">
                        {{ $student->created_at->diffForHumans() }}
                    </time>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-muted">Реєстрацій поки немає.</li>
            @endforelse
        </ul>
    </section>
</div>
