<dialog id="plan-reset-dialog" class="plan-dialog" aria-labelledby="plan-reset-title" aria-describedby="plan-reset-description"
    x-data x-on:close="$el.querySelector('form').reset()"
    @error('confirm_reset', 'planReset') x-init="$el.showModal()" @enderror>
    <form method="POST" action="{{ route('subjects.plan.reset', $activeSubject) }}" class="space-y-4">
        @csrf
        <h2 id="plan-reset-title">Скинути план?</h2>
        <p id="plan-reset-description" class="text-sm leading-relaxed text-muted">
            Вас буде відписано від предмета «{{ $activeSubject->title }}». План, позначки про завершення, час навчання
            та збережені результати практики буде видалено без можливості відновлення. Якщо ви запишетеся знову,
            то почнете з актуального плану предмета.
        </p>
        <label class="flex w-fit cursor-pointer items-start gap-2 text-sm">
            <input type="checkbox" name="confirm_reset" value="1" required class="mt-0.5 size-4 shrink-0 accent-ink"
                @error('confirm_reset', 'planReset') aria-invalid="true" aria-describedby="plan-reset-error" @enderror>
            <span>Я погоджуюся втратити весь прогрес із цього предмета.</span>
        </label>
        @error('confirm_reset', 'planReset')
            <p id="plan-reset-error" class="text-sm text-error" role="alert">{{ $message }}</p>
        @enderror
        <div class="flex flex-wrap justify-end gap-2">
            <x-button variant="secondary" formmethod="dialog" formnovalidate autofocus>Скасувати</x-button>
            <button type="submit" class="action bg-error text-white hover:bg-error/90">Скинути план і відписатися</button>
        </div>
    </form>
</dialog>
