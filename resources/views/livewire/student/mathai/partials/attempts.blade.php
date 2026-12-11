{{-- Finished attempts of one topic test. Expects $attempts (newest first). --}}
@if ($attempts->isNotEmpty())
    <section class="panel overflow-hidden" aria-labelledby="attempts-title">
        <h2 id="attempts-title" class="border-b border-line px-4 py-4 sm:px-6">Попередні спроби</h2>
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-paper text-xs font-semibold text-muted">
                <tr>
                    <th scope="col" class="px-4 py-2.5 sm:px-6">Дата</th>
                    <th scope="col" class="px-4 py-2.5 sm:px-6">Бали</th>
                    <th scope="col" class="px-4 py-2.5 sm:px-6">Результат</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($attempts as $attempt)
                    <tr>
                        <td class="px-4 py-2.5 text-muted sm:px-6">{{ $attempt->finished_at->timezone(config('learning.timezone'))->format('d.m.Y H:i') }}</td>
                        <td class="px-4 py-2.5 tabular-nums sm:px-6">{{ $attempt->score }} з {{ $attempt->max_score }}</td>
                        <td class="px-4 py-2.5 font-semibold tabular-nums sm:px-6">{{ $attempt->percentage() }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endif
