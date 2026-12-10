<div class="flex items-center gap-2" data-bank-option>
    <label class="flex min-w-0 flex-1 items-center gap-2">
        <input name="questions[{{ $index }}][correct_option]" value="{{ $optionIndex }}" type="radio"
            class="size-4 shrink-0 accent-ink" aria-label="Правильний варіант {{ is_numeric($optionIndex) ? (int) $optionIndex + 1 : $optionIndex }}"
            @checked(isset($question['correct_option']) && (string) $question['correct_option'] === (string) $optionIndex)>
        <input name="questions[{{ $index }}][options][]" type="text" class="field" maxlength="2000"
            value="{{ is_string($option) ? $option : '' }}" placeholder="Варіант відповіді" aria-label="Текст варіанта відповіді">
    </label>
    <button type="button" class="action action-secondary shrink-0" data-bank-remove-option aria-label="Видалити варіант">×</button>
</div>
