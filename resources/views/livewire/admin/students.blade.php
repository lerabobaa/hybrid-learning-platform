<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Students</h1>
            <p class="mt-1 text-slate-500">{{ number_format($students->total()) }} {{ Str::plural('student', $students->total()) }}{{ $search !== '' ? ' matching your search' : ' registered' }}</p>
        </div>

        <div class="w-full sm:w-72">
            <label for="search" class="sr-only">Search students</label>
            <input
                id="search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Search by name or email…"
                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm shadow-xs outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
            >
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-5 py-3">ID</th>
                    <th scope="col" class="px-5 py-3">Name</th>
                    <th scope="col" class="px-5 py-3">Email</th>
                    <th scope="col" class="px-5 py-3">Registered</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100" wire:loading.class="opacity-60">
                @forelse ($students as $student)
                    <tr wire:key="student-{{ $student->id }}">
                        <td class="px-5 py-3 tabular-nums text-slate-500">{{ $student->id }}</td>
                        <td class="px-5 py-3 font-medium">{{ $student->name }}</td>
                        <td class="px-5 py-3 text-slate-600">{{ $student->email }}</td>
                        <td class="px-5 py-3 whitespace-nowrap text-slate-500">
                            <time datetime="{{ $student->created_at->toIso8601String() }}" title="{{ $student->created_at->format('Y-m-d H:i') }}">
                                {{ $student->created_at->format('M j, Y') }}
                            </time>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12 text-center text-slate-500">
                            {{ $search !== '' ? 'No students match your search.' : 'No students have registered yet.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $students->links() }}
</div>
