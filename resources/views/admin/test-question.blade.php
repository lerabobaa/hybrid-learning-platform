<details data-bank-question data-bank-key="{{ $index }}" class="rounded-xl border border-line" @if ($open ?? false) open @endif>
    <summary class="cursor-pointer px-4 py-3 font-semibold">
        Питання <span data-bank-number>{{ is_numeric($index) ? (int) $index + 1 : '' }}</span>
    </summary>
    <div class="space-y-5 border-t border-line p-4">
        <input type="hidden" name="questions[{{ $index }}][id]" data-bank-id value="{{ $question['id'] ?? '' }}">
        <x-content-editor :subject="$subject" editor-id="question-{{ $index }}-title" name="questions[{{ $index }}][title]"
            label="Заголовок питання" :content="is_string($question['title'] ?? null) ? $question['title'] : ''" compact />
        <x-content-editor :subject="$subject" editor-id="question-{{ $index }}-text" name="questions[{{ $index }}][content]"
            label="Текст питання" :content="is_string($question['content'] ?? null) ? $question['content'] : ''" compact />

        <fieldset class="space-y-2">
            <legend class="font-semibold">Варіанти відповіді</legend>
            <p class="text-sm text-muted">Позначте одну правильну відповідь. У варіантах можна використовувати LaTeX.</p>
            <div data-bank-options class="space-y-2">
                @foreach (is_array($question['options'] ?? null) ? array_slice(array_values($question['options']), 0, \App\Support\TestQuestionBank::MAX_OPTIONS) : ['', ''] as $optionIndex => $option)
                    @include('admin.test-option')
                @endforeach
            </div>
            <x-button type="button" variant="secondary" data-bank-add-option>Додати варіант</x-button>
        </fieldset>
        <x-button type="button" variant="secondary" class="text-error" data-bank-remove-question>Видалити питання</x-button>
    </div>
</details>
