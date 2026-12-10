import { mountPracticeFrame } from './practice-frame.js';
import { mountPracticePlayer } from './practice-player.js';

function previewSteps(field) {
    const steps = JSON.parse(field.value);
    const ids = new Set();
    const text = (value, max) => typeof value === 'string' && value.trim() !== '' && value.length <= max;
    if (!Array.isArray(steps) || !steps.length || steps.length > Number(field.dataset.maxSteps)) throw new Error();

    return steps.map((step) => {
        if (!step || typeof step.id !== 'string' || !/^[a-z][a-z0-9-]{0,39}$/.test(step.id)
            || ids.has(step.id) || !text(step.title, 160) || (step.prompt != null && typeof step.prompt !== 'string')) {
            throw new Error();
        }
        const hints = step.hints === undefined ? [] : step.hints;
        if (!Array.isArray(hints) || hints.length > Number(field.dataset.maxHints) || !hints.every((hint) => text(hint, 600))) throw new Error();
        ids.add(step.id);
        return { ...step, hints };
    });
}

export function mountPracticeEditor(root) {
    const events = new AbortController();
    const { signal } = events;
    const dialog = root.querySelector('[data-preview-dialog]');
    const legacy = root.querySelector('[data-preview-frame]');
    const slot = root.querySelector('[data-preview-slot]');
    const template = root.querySelector('[data-preview-template]');
    const stepsField = root.querySelector('[data-practice-steps-field]');
    const previewError = root.querySelector('[data-preview-error]');
    const copyStatus = root.querySelector('[data-copy-status]');
    let stop;

    root.querySelector('[data-copy-practice-prompt]').addEventListener('click', async () => {
        const prompt = root.querySelector('[data-practice-ai-prompt]');
        try {
            await navigator.clipboard.writeText(prompt.value.trim());
            copyStatus.textContent = 'Інструкцію скопійовано.';
        } catch {
            prompt.focus();
            prompt.select();
            copyStatus.textContent = 'Текст виділено. Скопіюйте його клавішами Ctrl+C або ⌘C.';
        }
    }, { signal });

    root.querySelector('[data-preview-open]').addEventListener('click', () => {
        stop?.();
        const code = Object.fromEntries(Array.from(root.querySelectorAll('[data-practice-code]'), (field) => [
            field.dataset.practiceCode, field.value,
        ]));

        previewError.hidden = true;
        slot.replaceChildren();
        legacy.hidden = true;
        if (!stepsField.value.trim() && !stepsField.required) {
            legacy.hidden = false;
            const frame = mountPracticeFrame(legacy, code);
            stop = () => frame.destroy();
        } else {
            let steps;
            try {
                steps = previewSteps(stepsField);
            } catch {
                previewError.textContent = 'Перевірте JSON у полі «Кроки». Кожен крок має мати унікальний id та назву title.';
                previewError.hidden = false;
                stepsField.focus();
                return;
            }

            slot.append(template.content.cloneNode(true));
            stop = mountPracticePlayer(slot.firstElementChild, { code, steps });
        }
        dialog.showModal();
    }, { signal });

    root.querySelector('[data-preview-close]').addEventListener('click', () => dialog.close(), { signal });
    dialog.addEventListener('close', () => {
        if (!dialog.open) stop?.();
    }, { signal });

    return () => {
        events.abort();
        stop?.();
    };
}
