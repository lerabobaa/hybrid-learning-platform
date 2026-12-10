@props(['subject', 'editorId', 'name', 'label', 'content' => '', 'required' => false, 'compact' => false])

@php
    $preview = \App\Support\TheoryContent::sanitize($content);
@endphp

<section class="space-y-3" data-theory-editor @if ($required) data-editor-required @endif aria-labelledby="{{ $editorId }}-title"
    data-preview-url="{{ route('admin.subjects.theory.preview', $subject) }}"
    data-upload-url="{{ route('admin.subjects.theory.images.store', $subject) }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 id="{{ $editorId }}-title">{{ $label }}</h2>
        <div data-editor-controls hidden class="flex flex-wrap items-center gap-1" role="group" aria-label="Режим редагування">
            <button type="button" class="editor-mode" data-editor-mode="html" aria-pressed="true" aria-controls="{{ $editorId }}-source">HTML</button>
            <button type="button" class="editor-mode" data-editor-mode="visual" aria-pressed="false" aria-controls="{{ $editorId }}-visual">Візуальний редактор</button>
            <x-button type="button" variant="secondary" data-open-video>Додати YouTube</x-button>
        </div>
    </div>
    <p id="{{ $editorId }}-help" class="text-sm text-muted">
        Вставте HTML з атрибутами <code>style</code>. Для LaTeX використовуйте <code>\(…\)</code> або <code>$…$</code> у тексті та <code>\[…\]</code> або <code>$$…$$</code> на окремому рядку.
    </p>
    <div class="grid items-start gap-3 lg:grid-cols-2">
        <div id="{{ $editorId }}-source" data-editor-source class="min-w-0 overflow-hidden rounded-xl border border-line">
            <label for="{{ $editorId }}-content" class="block border-b border-line bg-paper px-3 py-2 text-sm font-semibold">HTML-код</label>
            <textarea id="{{ $editorId }}-content" name="{{ $name }}" data-editor-input @class(['block w-full resize-y px-3 py-3 font-mono text-sm leading-relaxed', 'min-h-28' => $compact, 'min-h-80' => ! $compact])
                aria-describedby="{{ $editorId }}-help" spellcheck="false" maxlength="{{ \App\Support\TheoryContent::MAX_LENGTH }}" @required($required)>{{ $content }}</textarea>
        </div>
        <div id="{{ $editorId }}-visual" data-editor-visual hidden class="min-w-0">
            <textarea data-visual-editor aria-label="{{ $label }}"></textarea>
        </div>
        <section class="min-w-0 overflow-hidden rounded-xl border border-line" aria-labelledby="{{ $editorId }}-preview-title">
            <h3 id="{{ $editorId }}-preview-title" class="border-b border-line bg-paper px-3 py-2 text-sm">Перегляд для учня</h3>
            <div @class(['max-h-[42rem] overflow-auto', 'min-h-28' => $compact, 'min-h-80' => ! $compact])>
                <p data-preview-empty @if (filled($preview)) hidden @endif class="p-4 text-sm text-muted">Додайте зміст, щоб побачити результат.</p>
                <div data-theory-preview class="theory-content p-4">{!! $preview !!}</div>
            </div>
        </section>
    </div>
    <p data-editor-status class="text-sm text-error" role="status" hidden></p>
    <dialog data-editor-dialog class="plan-dialog" aria-labelledby="{{ $editorId }}-media-title">
        <div class="space-y-4">
            <h2 id="{{ $editorId }}-media-title">Відео YouTube</h2>
            <label class="block text-sm font-semibold">
                Посилання на відео
                <input type="url" data-media-url class="field mt-1.5" placeholder="https://">
            </label>
            <p data-media-error class="text-sm text-error" role="alert" hidden></p>
            <div class="flex flex-wrap justify-end gap-2">
                <x-button type="button" variant="secondary" data-media-cancel>Скасувати</x-button>
                <x-button type="button" data-media-insert>Додати</x-button>
            </div>
        </div>
    </dialog>
</section>
