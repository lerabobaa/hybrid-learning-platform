<div class="space-y-4">
    <header class="panel paper-grid page-heading flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1>Учні</h1>
            <p class="mt-2 text-sm text-muted">{{ trim($search) !== '' ? 'Знайдено' : 'Зареєстровано' }} · {{ number_format($students->total(), 0, ',', ' ') }}</p>
        </div>

        <div class="w-full sm:max-w-72">
            <label for="search" class="sr-only">Пошук учнів</label>
            <input
                id="search"
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Ім’я або електронна пошта"
                class="field"
            >
        </div>
    </header>

    <div class="panel overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-paper text-xs font-semibold text-muted">
                <tr>
                    <th scope="col" class="px-3 py-3 sm:px-5">№</th>
                    <th scope="col" class="px-3 py-3 sm:px-5">Ім’я</th>
                    <th scope="col" class="hidden px-5 py-3 lg:table-cell">Електронна пошта</th>
                    <th scope="col" class="px-3 py-3 sm:px-5">Дата реєстрації</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line" wire:loading.class="opacity-60">
                @forelse ($students as $student)
                    <tr wire:key="student-{{ $student->id }}">
                        <td class="px-3 py-3 tabular-nums text-muted sm:px-5">{{ $student->id }}</td>
                        <td class="px-3 py-3 sm:px-5">
                            <span class="font-semibold wrap-anywhere">{{ $student->name }}</span>
                            <span class="block text-xs wrap-anywhere text-muted lg:hidden">{{ $student->email }}</span>
                        </td>
                        <td class="hidden px-5 py-3 wrap-anywhere text-muted lg:table-cell">{{ $student->email }}</td>
                        <td class="px-3 py-3 text-muted sm:px-5">
                            <time datetime="{{ $student->created_at->toIso8601String() }}" title="{{ $student->created_at->format('d.m.Y H:i') }}">
                                {{ $student->created_at->format('d.m.Y') }}
                            </time>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-5 py-10 text-center text-muted">
                            {{ trim($search) !== '' ? 'За цим запитом учнів не знайдено.' : 'Реєстрацій поки немає.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $students->links('partials.pagination') }}
</div>
