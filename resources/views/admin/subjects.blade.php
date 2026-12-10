@component('layouts.admin', ['title' => 'Предмети'])
    <div class="space-y-4">
        <header class="panel paper-grid page-heading">
            <h1>Предмети</h1>
        </header>

        @if (session('subjectStatus'))
            <p class="panel bg-done-soft p-3 text-sm font-semibold text-done" role="status">{{ session('subjectStatus') }}</p>
        @endif

        <div class="grid items-start gap-4 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
            <section class="panel space-y-4 p-4 sm:p-6">
                <h2>Додати предмет</h2>

                <form method="POST" action="{{ route('admin.subjects.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label for="title" class="text-sm font-semibold">Назва</label>
                        <input id="title" name="title" type="text" value="{{ old('title') }}" maxlength="120" required class="field mt-1.5"
                            @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                        @error('title')
                            <p id="title-error" class="mt-1.5 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="description" class="text-sm font-semibold">Короткий опис</label>
                        <textarea id="description" name="description" rows="4" maxlength="500" required class="field mt-1.5 resize-y"
                            aria-describedby="description-hint @error('description') description-error @enderror"
                            @error('description') aria-invalid="true" @enderror>{{ old('description') }}</textarea>
                        <p id="description-hint" class="mt-1.5 text-xs text-muted">До 500 символів. Учні побачать опис на сторінці предмета.</p>
                        @error('description')
                            <p id="description-error" class="mt-1.5 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="icon" class="text-sm font-semibold">Іконка</label>
                        <input id="icon" name="icon" type="file" accept="image/png,image/jpeg,image/webp" required
                            class="field mt-1.5 cursor-pointer file:me-2 file:cursor-pointer file:rounded-lg file:border-0 file:bg-ink-soft file:px-2 file:py-1 file:text-sm file:font-semibold file:text-ink"
                            aria-describedby="icon-hint @error('icon') icon-error @enderror"
                            @error('icon') aria-invalid="true" @enderror>
                        <p id="icon-hint" class="mt-1.5 text-xs text-muted">PNG, JPEG або WebP · до 2 МБ</p>
                        @error('icon')
                            <p id="icon-error" class="mt-1.5 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-button class="w-full sm:w-auto">Створити предмет</x-button>
                </form>
            </section>

            <section class="panel overflow-hidden">
                <h2 class="border-b border-line px-4 py-4 sm:px-6">Доступні учням</h2>
                <ul class="divide-y divide-line">
                    @forelse ($subjects as $subject)
                        <li class="flex items-start gap-3 px-4 py-3.5 sm:px-6">
                            <x-subject-icon :subject="$subject" class="size-10" />
                            <div class="min-w-0">
                                <h3 class="wrap-anywhere">{{ $subject->title }}</h3>
                                <p class="mt-0.5 text-sm wrap-anywhere whitespace-pre-line text-muted">{{ $subject->description }}</p>
                                <a class="text-link mt-2 inline-block text-sm" href="{{ route('admin.subjects.plan', $subject) }}" wire:navigate>Навчальний план</a>
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-6 text-sm text-muted sm:px-6">Предметів поки немає.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
@endcomponent
