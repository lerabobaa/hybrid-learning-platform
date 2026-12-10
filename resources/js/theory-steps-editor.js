import { mountTheoryFrame } from './theory-frame.js';

export function mountTheoryStepsEditor(root) {
    const events = new AbortController();
    const { signal } = events;
    const list = root.querySelector('[data-theory-steps-list]');
    const template = root.querySelector('[data-theory-step-template]');
    const add = root.querySelector('[data-add-theory-step]');
    const limit = Number(root.dataset.limit);
    const previews = new Map();
    let sequence = 0;

    function refresh() {
        const steps = [...list.children];
        add.disabled = steps.length >= limit;
        steps.forEach((step, index) => {
            const title = step.querySelector('[data-theory-step-title]').value.trim() || 'Новий крок';
            step.querySelector('[data-theory-step-heading]').textContent = `${index + 1}. ${title}`;
            step.querySelector('[data-theory-step-action="up"]').disabled = index === 0;
            step.querySelector('[data-theory-step-action="down"]').disabled = index === steps.length - 1;
            step.querySelector('[data-theory-step-action="remove"]').disabled = steps.length === 1;
        });
    }

    add.addEventListener('click', () => {
        if (add.disabled) return;
        let key;
        do {
            key = `new-${++sequence}`;
        } while (list.querySelector(`[id="theory-step-${key}-content"]`));

        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__step__', key));
        refresh();
        list.lastElementChild.querySelector('[data-theory-step-title]').focus();
    }, { signal });

    list.addEventListener('click', (event) => {
        const step = event.target.closest('[data-theory-step]');
        if (!step) return;
        const action = event.target.closest('[data-theory-step-action]')?.dataset.theoryStepAction;
        if (action === 'up' && step.previousElementSibling) step.previousElementSibling.before(step);
        if (action === 'down' && step.nextElementSibling) step.nextElementSibling.after(step);
        if (action === 'remove' && list.children.length > 1) {
            const focus = (step.nextElementSibling ?? step.previousElementSibling).querySelector('summary');
            const dialog = step.querySelector('[data-theory-code-dialog]');
            previews.get(dialog)?.();
            previews.delete(dialog);
            step.remove();
            focus.focus();
        } else if (action) {
            step.querySelector('summary').focus();
        }
        if (action) refresh();

        if (event.target.closest('[data-theory-code-preview]')) {
            const dialog = step.querySelector('[data-theory-code-dialog]');
            const stop = mountTheoryFrame(dialog.querySelector('[data-theory-code-slot]'), {
                html: step.querySelector('[data-editor-input]').value,
                css: step.querySelector('[data-theory-step-css]').value,
                javascript: step.querySelector('[data-theory-step-javascript]').value,
                title: step.querySelector('[data-theory-step-title]').value || 'Перегляд кроку',
            });
            previews.set(dialog, stop);
            dialog.showModal();
        }
        if (event.target.closest('[data-theory-code-close]')) step.querySelector('[data-theory-code-dialog]').close();
    }, { signal });

    root.addEventListener('input', (event) => {
        if (event.target.matches('[data-theory-step-title]')) refresh();
    }, { signal });
    root.addEventListener('invalid', (event) => {
        const step = event.target.closest('[data-theory-step]');
        if (step) step.open = true;
    }, { capture: true, signal });
    root.addEventListener('close', (event) => {
        previews.get(event.target)?.();
        previews.delete(event.target);
    }, { capture: true, signal });

    refresh();
    return () => {
        events.abort();
        for (const stop of previews.values()) stop();
        previews.clear();
    };
}
