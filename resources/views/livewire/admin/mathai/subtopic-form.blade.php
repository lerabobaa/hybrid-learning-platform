@use('App\Models\MathAi\Subtopic')

<div class="space-y-4">
    <nav aria-label="Навігація" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
        <a href="{{ route('admin.lessons') }}" class="text-link" wire:navigate>Уроки</a>
        <span class="text-muted" aria-hidden="true">/</span>
        <a href="{{ route('admin.lessons.topic', $topic) }}" class="text-link" wire:navigate>{{ $topic->title }}</a>
    </nav>

    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">{{ $subtopic ? 'Редагування підтеми' : 'Нова підтема' }}</p>
        <h1 class="wrap-anywhere">{{ $subtopic?->title ?? 'Нова підтема' }}</h1>
    </header>

    @include('livewire.admin.mathai.partials.status')

    <form wire:submit="save" class="grid items-start gap-4 xl:grid-cols-2">
        <section class="panel grid gap-4 p-4 sm:p-6">
            <x-input label="Назва" name="title" required maxlength="200" />
            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_7rem]">
                <x-input label="Адреса (латиницею)" name="slug" maxlength="120" placeholder="Створиться з назви" />
                <x-input label="Порядок" name="position" type="number" min="1" max="999" required />
            </div>

            <div>
                <label for="summary" class="text-sm font-semibold">Короткий опис</label>
                <textarea id="summary" wire:model="summary" rows="2" maxlength="500" class="field mt-1.5 resize-y"></textarea>
                @include('livewire.admin.mathai.partials.field-error', ['name' => 'summary'])
            </div>

            <div>
                <label for="cheat_sheet" class="text-sm font-semibold">Шпаргалка</label>
                <textarea id="cheat_sheet" wire:model.live.debounce.600ms="cheat_sheet" rows="18" class="field mt-1.5 resize-y font-mono text-sm"
                    @error('cheat_sheet') aria-invalid="true" @enderror></textarea>
                @include('livewire.admin.mathai.partials.field-error', ['name' => 'cheat_sheet'])
                <div class="mt-1.5">@include('livewire.admin.mathai.partials.markdown-help')</div>
            </div>

            <x-input label="Посилання на онлайн-урок" name="lesson_url" type="url" placeholder="https://…" maxlength="2048" />

            <div>
                <label for="interactive_type" class="text-sm font-semibold">Інтерактив (з’явиться згодом)</label>
                <select id="interactive_type" wire:model="interactive_type" class="field mt-1.5">
                    <option value="">Не заплановано</option>
                    @foreach (Subtopic::INTERACTIVE_TYPES as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
                @include('livewire.admin.mathai.partials.field-error', ['name' => 'interactive_type'])
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <x-button target="save">Зберегти підтему</x-button>
                @if ($subtopic)
                    <button type="button" wire:click="delete" class="action text-error hover:bg-error/5"
                        wire:confirm="Видалити підтему «{{ $subtopic->title }}»? Прив’язані до неї завдання тесту залишаться в темі.">
                        Видалити
                    </button>
                @endif
            </div>
        </section>

        <section class="panel p-4 sm:p-6 xl:sticky xl:top-4" aria-labelledby="preview-title">
            <h2 id="preview-title" class="mb-4">Як побачить учень</h2>
            @if (trim($cheat_sheet) === '')
                <p class="text-sm text-muted">Шпаргалка порожня.</p>
            @else
                <div class="theory-content mathai-cheat-sheet" data-mathai-math>{{ $preview }}</div>
            @endif
        </section>
    </form>
</div>
