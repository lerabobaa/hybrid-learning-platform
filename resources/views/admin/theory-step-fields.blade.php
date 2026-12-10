@php
    $editorId = 'theory-step-'.$index;
    $value = fn ($key) => is_string($step[$key] ?? null) ? $step[$key] : '';
@endphp
<details class="rounded-xl border border-line" data-theory-step @if ($expanded) open @endif>
    <summary class="cursor-pointer rounded-t-xl bg-paper px-4 py-3 text-sm font-semibold">
        <span data-theory-step-heading>{{ $value('title') ?: 'Новий крок' }}</span>
    </summary>
    <div class="space-y-4 px-4 py-4">
        <input type="hidden" name="steps[{{ $index }}][id]" value="{{ $value('id') }}">
        <div class="flex flex-wrap gap-2">
            <x-button type="button" variant="secondary" data-theory-step-action="up">Перемістити вище</x-button>
            <x-button type="button" variant="secondary" data-theory-step-action="down">Перемістити нижче</x-button>
            <x-button type="button" variant="secondary" data-theory-step-action="remove">Видалити крок</x-button>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <label class="block text-sm font-semibold">
                Назва кроку
                <input class="field mt-1" name="steps[{{ $index }}][title]" value="{{ $value('title') }}" data-theory-step-title maxlength="160" required>
            </label>
            <label class="block text-sm font-semibold">
                Текст основної кнопки
                <input class="field mt-1" name="steps[{{ $index }}][button_label]" value="{{ $value('button_label') }}" maxlength="80" placeholder="Далі / Завершити теорію">
            </label>
        </div>
        <label class="block text-sm font-semibold">
            Коротко про крок
            <textarea class="field mt-1 min-h-20" name="steps[{{ $index }}][summary]" maxlength="{{ \App\Models\TheoryStep::MAX_SUMMARY_LENGTH }}">{{ $value('summary') }}</textarea>
        </label>
        <x-content-editor :subject="$subject" :editor-id="$editorId" :name="'steps['.$index.'][html]'" label="Зміст кроку" :content="$value('html')" required compact />
        <details class="rounded-xl border border-line px-3 py-3" @if ($value('css') !== '' || $value('javascript') !== '') open @endif>
            <summary class="cursor-pointer text-sm font-semibold">CSS і JavaScript</summary>
            <div class="mt-3 grid gap-3 lg:grid-cols-2">
                <label class="block text-sm font-semibold">
                    CSS
                    <textarea class="field mt-1 min-h-28 font-mono" name="steps[{{ $index }}][css]" data-theory-step-css maxlength="{{ \App\Support\TheoryContent::MAX_LENGTH }}" spellcheck="false">{{ $value('css') }}</textarea>
                </label>
                <label class="block text-sm font-semibold">
                    JavaScript
                    <textarea class="field mt-1 min-h-28 font-mono" name="steps[{{ $index }}][javascript]" data-theory-step-javascript maxlength="{{ \App\Support\TheoryContent::MAX_LENGTH }}" spellcheck="false">{{ $value('javascript') }}</textarea>
                </label>
            </div>
            <x-button type="button" variant="secondary" class="mt-3" data-theory-code-preview>Переглянути крок із кодом</x-button>
            <dialog class="plan-dialog max-w-3xl" data-theory-code-dialog aria-label="Перегляд кроку">
                <div data-theory-code-slot></div>
                <x-button type="button" variant="secondary" class="mt-3" data-theory-code-close>Закрити</x-button>
            </dialog>
        </details>
    </div>
</details>
