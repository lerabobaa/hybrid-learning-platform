import { renderTheoryMath } from './theory-math.js';

function youtubeEmbedUrl(address) {
    let url;

    try {
        url = new URL(address.trim());
    } catch {
        return null;
    }

    const host = url.hostname.replace(/^(www|m|music)\./, '');
    const parts = url.pathname.split('/');
    const id = host === 'youtu.be' ? parts[1] : url.searchParams.get('v') ?? parts[2];

    if (['youtube.com', 'youtube-nocookie.com', 'youtu.be'].includes(host) && /^[\w-]{11}$/.test(id ?? '')) {
        return `https://www.youtube-nocookie.com/embed/${id}`;
    }

    return null;
}

export function mountTheoryEditor(root) {
    const lifetime = new AbortController();
    const { signal } = lifetime;
    const form = root.closest('form');
    const csrf = form.elements._token.value;
    const source = root.querySelector('[data-editor-source]');
    const input = root.querySelector('[data-editor-input]');
    const visual = root.querySelector('[data-editor-visual]');
    const preview = root.querySelector('[data-theory-preview]');
    const previewEmpty = root.querySelector('[data-preview-empty]');
    const controls = root.querySelector('[data-editor-controls]');
    const modeButtons = [...controls.querySelectorAll('[data-editor-mode]')];
    const status = root.querySelector('[data-editor-status]');
    const dialog = root.querySelector('[data-editor-dialog]');
    const videoAddress = dialog.querySelector('[data-media-url]');
    const videoError = dialog.querySelector('[data-media-error]');
    const required = root.hasAttribute('data-editor-required');
    let previewSource = input.defaultValue;
    let previewHtml = preview.innerHTML;
    let request;
    let timer;
    let editor;
    let visualValue;
    let mode = 'html';

    function showError(message) {
        status.textContent = message;
        status.hidden = false;
    }

    async function updatePreview() {
        const value = input.value;
        request?.abort();
        status.hidden = true;

        if (value === previewSource) return true;

        const current = new AbortController();
        request = current;

        try {
            const response = await fetch(root.dataset.previewUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                signal: current.signal,
                body: JSON.stringify({ content: value }),
            });

            if (!response.ok) {
                const result = await response.json().catch(() => ({}));
                showError(result.errors?.content?.[0] ?? 'Не вдалося оновити перегляд. Спробуйте ще раз.');
                return false;
            }

            const { html } = await response.json();
            if (current.signal.aborted || input.value !== value) return false;

            previewSource = value;
            previewHtml = html;
            preview.innerHTML = html;
            previewEmpty.hidden = html.trim() !== '';
            renderTheoryMath(preview);

            return true;
        } catch {
            if (!current.signal.aborted) showError('Не вдалося оновити перегляд. Спробуйте ще раз.');
            return false;
        }
    }

    function schedulePreview() {
        clearTimeout(timer);
        request?.abort();
        timer = setTimeout(updatePreview, 300);
    }

    function syncVisual() {
        if (mode !== 'visual') return;

        const value = editor.value;
        if (value === visualValue) return;

        visualValue = input.value = value;
        schedulePreview();
    }

    async function changeMode(next, button) {
        if (next === mode) return;

        if (next === 'visual') {
            clearTimeout(timer);
            button.disabled = true;
            try {
                const { createVisualEditor } = await import('./theory-visual-editor.js');
                if (signal.aborted || !await updatePreview()) return;

                visual.hidden = false;
                editor ??= createVisualEditor(visual.querySelector('textarea'), {
                    csrf,
                    uploadUrl: root.dataset.uploadUrl,
                    onChange: syncVisual,
                });
                if (input.value !== visualValue) {
                    editor.value = previewHtml;
                    visualValue = editor.value;
                }
            } catch {
                visual.hidden = true;
                showError('Не вдалося відкрити візуальний редактор. HTML можна редагувати далі.');
                return;
            } finally {
                button.disabled = false;
            }
        } else {
            syncVisual();
        }

        mode = next;
        source.hidden = mode === 'visual';
        input.required = required && mode === 'html';
        visual.hidden = mode === 'html';

        for (const control of modeButtons) {
            control.setAttribute('aria-pressed', String(control.dataset.editorMode === mode));
        }
    }

    function insertVideo() {
        const url = youtubeEmbedUrl(videoAddress.value);
        if (!url) {
            videoError.textContent = 'Введіть посилання на відео YouTube.';
            videoError.hidden = false;
            return;
        }

        dialog.close();
        const frame = document.createElement('iframe');
        frame.src = url;
        frame.title = 'Відео YouTube';
        frame.allowFullscreen = true;

        if (mode === 'visual') {
            editor.s.focus();
            editor.s.insertHTML(frame.outerHTML);
            syncVisual();
        } else {
            input.setRangeText(frame.outerHTML, input.selectionStart, input.selectionEnd, 'end');
            schedulePreview();
            input.focus();
        }
    }

    for (const button of modeButtons) {
        button.addEventListener('click', () => changeMode(button.dataset.editorMode, button), { signal });
    }

    input.addEventListener('input', schedulePreview, { signal });
    form.addEventListener('submit', (event) => {
        syncVisual();
        if (!required || input.value.trim()) return;
        event.preventDefault();
        showError('Додайте зміст.');
    }, { signal });
    root.querySelector('[data-open-video]').addEventListener('click', () => {
        videoAddress.value = '';
        videoError.hidden = true;
        dialog.showModal();
        videoAddress.focus();
    }, { signal });
    dialog.querySelector('[data-media-cancel]').addEventListener('click', () => dialog.close(), { signal });
    dialog.querySelector('[data-media-insert]').addEventListener('click', insertVideo, { signal });
    videoAddress.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        insertVideo();
    }, { signal });
    preview.addEventListener('click', (event) => {
        if (event.target.closest('a')) event.preventDefault();
    }, { signal });

    controls.hidden = false;
    renderTheoryMath(preview);
    if (input.value !== previewSource) updatePreview();

    return () => {
        lifetime.abort();
        request?.abort();
        clearTimeout(timer);
        editor?.destruct();
    };
}
