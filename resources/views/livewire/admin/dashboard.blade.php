<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
        <p class="mt-1 text-slate-500">Overview of the platform.</p>
    </div>

    <dl class="grid gap-4 sm:grid-cols-3">
        @foreach ([
            'Registered students' => $totalStudents,
            'New in the last 7 days' => $newThisWeek,
            'New today' => $newToday,
        ] as $label => $value)
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <dt class="text-sm text-slate-500">{{ $label }}</dt>
                <dd class="mt-2 text-3xl font-semibold tabular-nums">{{ number_format($value) }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="rounded-2xl border border-slate-200 bg-white">
        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h2 class="font-semibold">Latest registrations</h2>
            <a href="{{ route('admin.students') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-500" wire:navigate>View all students</a>
        </div>

        <ul class="divide-y divide-slate-100">
            @forelse ($recentStudents as $student)
                <li class="flex items-center justify-between gap-4 px-5 py-3 text-sm">
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ $student->name }}</p>
                        <p class="truncate text-slate-500">{{ $student->email }}</p>
                    </div>
                    <time class="shrink-0 text-slate-500" datetime="{{ $student->created_at->toIso8601String() }}">
                        {{ $student->created_at->diffForHumans() }}
                    </time>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-sm text-slate-500">No students have registered yet.</li>
            @endforelse
        </ul>
    </section>
</div>
