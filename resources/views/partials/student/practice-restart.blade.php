<div x-data>
    <x-button type="button" variant="secondary" x-on:click="$refs.restart.showModal()" aria-haspopup="dialog"
        aria-controls="practice-restart-{{ $entry->id }}">Пройти ще раз</x-button>

    <dialog x-ref="restart" id="practice-restart-{{ $entry->id }}" class="plan-dialog text-start text-text"
        aria-labelledby="practice-restart-title-{{ $entry->id }}" aria-describedby="practice-restart-description-{{ $entry->id }}">
        <form method="POST" action="{{ route('subjects.practice.restart', [$subject, $entry]) }}" class="grid gap-4">
            @csrf
            <input type="hidden" name="attempt" value="{{ $entry->practice_attempt }}">
            <div class="grid gap-2">
                <h2 id="practice-restart-title-{{ $entry->id }}">Почати нову спробу?</h2>
                <p id="practice-restart-description-{{ $entry->id }}" class="text-sm leading-relaxed text-muted">Ви почнете з першого завдання. Попередню спробу буде збережено в історії. Час нової спроби додасться до загального часу практики.</p>
            </div>
            <div class="grid gap-2 min-[26rem]:flex min-[26rem]:justify-end">
                <x-button variant="secondary" formmethod="dialog" autofocus>Скасувати</x-button>
                <x-button>Почати нову спробу</x-button>
            </div>
        </form>
    </dialog>
</div>
