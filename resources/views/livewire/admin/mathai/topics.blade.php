<div class="space-y-4">
    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">Математика · НМТ</p>
        <h1>Уроки</h1>
        <p class="mt-2 text-sm text-muted">Теми, підтеми зі шпаргалками та тестові завдання, які бачать учні на сторінці «Уроки».</p>
    </header>

    @include('livewire.admin.mathai.partials.status')

    <div class="panel overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-paper text-xs font-semibold text-muted">
                <tr>
                    <th scope="col" class="px-3 py-3 sm:px-5">№</th>
                    <th scope="col" class="px-3 py-3 sm:px-5">Тема</th>
                    <th scope="col" class="px-3 py-3 sm:px-5">Підтеми</th>
                    <th scope="col" class="px-3 py-3 sm:px-5">Завдання тесту</th>
                    <th scope="col" class="px-3 py-3 sm:px-5"><span class="sr-only">Дії</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($topics as $topic)
                    <tr wire:key="topic-{{ $topic->id }}">
                        <td class="px-3 py-3 tabular-nums text-muted sm:px-5">{{ $topic->position }}</td>
                        <td class="px-3 py-3 sm:px-5">
                            <span class="font-semibold">{{ $topic->title }}</span>
                            @if ($topic->description)
                                <span class="block text-xs text-muted">{{ Str::limit($topic->description, 120) }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 tabular-nums sm:px-5">{{ $topic->subtopics_count }}</td>
                        <td class="px-3 py-3 tabular-nums sm:px-5">{{ $topic->tasks_count }}</td>
                        <td class="px-3 py-3 text-right sm:px-5">
                            <a href="{{ route('admin.lessons.topic', $topic) }}" class="text-link" wire:navigate>Редагувати</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-muted">
                            Тем поки немає. Завантажте навчальний контент командою <code>php artisan db:seed --class=MathAiSeeder</code>.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
