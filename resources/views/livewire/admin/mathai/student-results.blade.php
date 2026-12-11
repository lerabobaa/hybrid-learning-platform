@php($timezone = config('learning.timezone'))

<div class="space-y-4">
    <nav aria-label="Навігація" class="text-sm">
        <a href="{{ route('admin.results') }}" class="text-link inline-flex items-center gap-1" wire:navigate><x-icon name="back" class="size-4" /> Усі результати</a>
    </nav>

    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">Результати учня</p>
        <h1 class="wrap-anywhere">{{ $student->name }}</h1>
        <p class="mt-2 text-sm text-muted wrap-anywhere">{{ $student->email }} · зареєстровано {{ $student->created_at->format('d.m.Y') }}</p>
    </header>

    @foreach ($progress as $item)
        @php($topicAttempts = $attempts->get($item['topic']->id, collect()))
        <section class="panel overflow-hidden" aria-labelledby="topic-{{ $item['topic']->id }}">
            <div class="grid gap-4 border-b border-line p-4 sm:p-6 md:grid-cols-[minmax(0,1fr)_minmax(0,22rem)]">
                <div>
                    <h2 id="topic-{{ $item['topic']->id }}">{{ $item['topic']->title }}</h2>
                    <p class="mt-1 text-sm text-muted">Завершених спроб: {{ $item['attempts'] }}</p>
                </div>
                <div class="grid gap-3">
                    @include('livewire.student.mathai.partials.topic-progress', ['item' => $item])
                </div>
            </div>

            @if ($topicAttempts->isEmpty())
                <p class="px-4 py-6 text-sm text-muted sm:px-6">Тест ще не розпочато.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($topicAttempts as $attempt)
                        <li wire:key="attempt-{{ $attempt->id }}">
                            <details class="group">
                                <summary class="flex cursor-pointer flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 text-sm hover:bg-paper sm:px-6">
                                    <span class="font-semibold">{{ $attempt->started_at->timezone($timezone)->format('d.m.Y H:i') }}</span>
                                    @if ($attempt->isFinished())
                                        <span class="tabular-nums">{{ $attempt->score }} з {{ $attempt->max_score }} балів</span>
                                        <span @class(['tag', 'bg-done-soft text-done' => $attempt->percentage() >= 80, 'bg-error/10 text-error' => $attempt->percentage() < 50])>{{ $attempt->percentage() }}%</span>
                                        <span class="text-muted">{{ max(1, (int) round($attempt->started_at->diffInMinutes($attempt->finished_at))) }} хв</span>
                                    @else
                                        <span class="tag tag-ink">Триває · відповідей {{ $attempt->answers->count() }} з {{ count($attempt->task_ids) }}</span>
                                    @endif
                                    <span class="ms-auto text-xs text-ink group-open:hidden">Показати відповіді</span>
                                    <span class="ms-auto hidden text-xs text-ink group-open:inline">Сховати</span>
                                </summary>

                                <div class="overflow-x-auto border-t border-line bg-paper/50">
                                    <table class="w-full text-left text-sm">
                                        <thead class="text-xs font-semibold text-muted">
                                            <tr>
                                                <th scope="col" class="px-4 py-2 sm:px-6">№</th>
                                                <th scope="col" class="px-4 py-2 sm:px-6">Формат</th>
                                                <th scope="col" class="px-4 py-2 sm:px-6">Відповідь учня</th>
                                                <th scope="col" class="px-4 py-2 sm:px-6">Правильна</th>
                                                <th scope="col" class="px-4 py-2 sm:px-6">Спроби</th>
                                                <th scope="col" class="px-4 py-2 sm:px-6">Бали</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line">
                                            @foreach ($attempt->answers->filter->task->sortBy(fn ($answer) => array_search($answer->task_id, $attempt->task_ids)) as $answer)
                                                <tr>
                                                    <td class="px-4 py-2 tabular-nums sm:px-6">{{ array_search($answer->task_id, $attempt->task_ids) + 1 }}</td>
                                                    <td class="px-4 py-2 sm:px-6">{{ $answer->task->type->shortLabel() }}</td>
                                                    <td class="px-4 py-2 sm:px-6">
                                                        <span @class(['font-semibold', 'text-done' => $answer->is_correct, 'text-error' => ! $answer->is_correct])>{{ $answer->task->responseText($answer->response) }}</span>
                                                    </td>
                                                    <td class="px-4 py-2 sm:px-6">{{ $answer->task->correctAnswerText() }}</td>
                                                    <td class="px-4 py-2 sm:px-6">
                                                        {{ $answer->tries }}
                                                        @if (! $answer->correct_first_try && $answer->is_correct)
                                                            <span class="text-xs text-muted">· з підказкою</span>
                                                        @endif
                                                    </td>
                                                    <td class="px-4 py-2 tabular-nums sm:px-6">{{ $answer->points }} / {{ $answer->task->maxPoints() }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </details>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach
</div>
