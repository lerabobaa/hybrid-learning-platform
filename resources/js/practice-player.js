import { mountPracticeFrame } from './practice-frame.js';

const mistakes = new Intl.PluralRules('uk');
const mistakeLabels = { one: 'помилка', few: 'помилки', many: 'помилок' };

function duration(milliseconds) {
    const seconds = Math.floor(milliseconds / 1000);
    return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
}

function outcome(correct) {
    if (correct === true) return 'correct';
    if (correct === false) return 'wrong';
    return null;
}

export function mountPracticePlayer(root, { code, steps, progress: saved = {}, completed = false }, reader) {
    const events = new AbortController();
    const { signal } = events;
    const find = (selector) => root.querySelector(selector);
    const segments = find('[data-step-segments]');
    const stepCount = find('[data-step-count]');
    const prompt = find('[data-step-prompt]');
    const title = find('[data-step-title]');
    const description = find('[data-step-description]');
    const slot = find('[data-activity-slot]');
    const hints = find('[data-practice-hints]');
    const hintList = find('[data-hint-list]');
    const takeHint = find('[data-take-hint]');
    const totals = find('[data-practice-totals]');
    const hintTotal = find('[data-hint-total]');
    const feedback = find('[data-practice-feedback]');
    const feedbackTitle = find('[data-feedback-title]');
    const feedbackDetail = find('[data-feedback-detail]');
    const next = find('[data-next-step]');
    const results = find('[data-practice-result]');
    const resultsList = find('[data-result-steps]');
    const error = find('[data-reading-status]');
    const clock = find('[data-practice-clock]');
    const clockLabel = find('[data-clock-label]');
    const totalTime = find('[data-practice-total-time]');
    const preview = !root.dataset.stepUrl && !completed;
    const started = performance.now();
    const draft = preview ? new Map() : undefined;
    let progress = { ...saved };
    let index = completed ? -1 : steps.findIndex(({ id }) => outcome(progress[id]?.correct) === null);
    let stepStarted = Math.max(Number(root.dataset.attemptStartedMs ?? 0), ...Object.values(progress).map(({ finished_ms }) => finished_ms ?? 0));
    let lastAction = Promise.resolve();
    let activity;
    let submitting = false;
    let requestingHint = false;

    function refresh() {
        let correct = 0;
        let wrong = 0;
        let usedHints = 0;
        segments.replaceChildren(...steps.map(({ id }, position) => {
            const segment = document.createElement('span');
            const result = outcome(progress[id]?.correct);
            segment.dataset.state = result ?? (position === index ? 'current' : 'pending');
            if (result === 'correct') correct++;
            if (result === 'wrong') wrong++;
            usedHints += progress[id]?.hints ?? 0;
            return segment;
        }));
        stepCount.textContent = `${index < 0 ? steps.length : index + 1} з ${steps.length}`;
        stepCount.setAttribute('aria-label', `${index < 0 ? 'Завдань' : 'Завдання'} ${stepCount.textContent}`);
        totals.textContent = `${correct} правильно · ${wrong} ${mistakeLabels[mistakes.select(wrong)]}`;
        hintTotal.textContent = `Використано підказок ${usedHints}`;

        const step = steps[index];
        const used = progress[step?.id]?.hints ?? 0;
        hints.hidden = !step?.hints.length;
        hintList.replaceChildren(...(step?.hints.slice(0, used) ?? []).map((text) => {
            const item = document.createElement('li');
            item.textContent = text;
            return item;
        }));
        takeHint.hidden = hints.hidden || used >= step.hints.length || outcome(progress[step.id]?.correct) !== null;
        takeHint.disabled = submitting || requestingHint;
    }

    function showError(message) {
        error.textContent = message;
        error.hidden = false;
    }

    function update(change) {
        lastAction = lastAction.catch(() => {}).then(async () => {
            const { step, hint, correct } = change;
            if (preview) {
                const result = progress[step] ?? {};
                progress[step] = { ...result, ...(hint ? { hints: hint } : { correct, finished_ms: viewedTime() }) };
                return;
            }

            const response = await fetch(root.dataset.stepUrl, {
                method: 'PATCH',
                keepalive: true,
                signal,
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Practice-Attempt': root.dataset.practiceAttempt,
                },
                body: JSON.stringify(change),
            });
            if (response.status === 409) throw new Error('Стан спроби змінився. Оновіть сторінку.');
            if (!response.ok) throw new Error('Не вдалося зберегти результат. Спробуйте ще раз.');
            const result = await response.json();
            progress = result.progress;
        });
        return lastAction;
    }

    function renderResults(focus) {
        results.hidden = false;
        resultsList.replaceChildren(...steps.map((step) => {
            const item = document.createElement('li');
            const label = document.createElement('span');
            const value = document.createElement('strong');
            const result = outcome(progress[step.id]?.correct);
            label.textContent = step.title;
            value.dataset.outcome = result ?? '';
            value.textContent = result === 'correct' ? 'Правильно' : result === 'wrong' ? 'Помилка' : 'Немає результату';
            item.append(label, value);
            return item;
        }));
        if (focus) find('[data-result-title]').focus();
    }

    function render(focus = false) {
        activity?.destroy();
        slot.replaceChildren();
        error.hidden = feedback.hidden = true;
        prompt.hidden = index < 0;
        refresh();

        if (index < 0) {
            showTime();
            renderResults(focus);
            return;
        }

        const step = steps[index];
        title.textContent = step.title;
        description.textContent = step.prompt ?? '';
        description.hidden = !step.prompt;
        const frame = document.createElement('iframe');
        frame.className = 'practice-activity';
        frame.title = `Вправа · ${step.title}`;
        frame.setAttribute('sandbox', 'allow-scripts');
        frame.referrerPolicy = 'no-referrer';
        slot.append(frame);
        activity = mountPracticeFrame(frame, code, {
            progressUrl: root.dataset.progressUrl,
            attempt: root.dataset.practiceAttempt,
            step: { id: step.id, index, total: steps.length },
            draft,
            async onSubmit(correct, detail) {
                if (submitting || outcome(progress[step.id]?.correct) !== null) return;
                submitting = takeHint.disabled = true;
                error.hidden = true;
                try {
                    await reader?.sync();
                    await update({ step: step.id, correct });
                    if (signal.aborted) return;
                    feedbackTitle.textContent = correct ? 'Правильно' : 'Помилка';
                    feedbackTitle.dataset.outcome = outcome(correct);
                    feedbackDetail.textContent = detail;
                    feedbackDetail.hidden = detail === '';
                    feedback.hidden = false;
                    frame.inert = true;
                    next.focus();
                } catch (failure) {
                    showError(failure.message);
                    throw failure;
                } finally {
                    submitting = false;
                    refresh();
                }
            },
        });
        if (focus) title.focus();
    }

    takeHint.addEventListener('click', async () => {
        const step = steps[index];
        if (!step || takeHint.disabled || takeHint.hidden) return;
        requestingHint = takeHint.disabled = true;
        error.hidden = true;
        try {
            await update({ step: step.id, hint: (progress[step.id]?.hints ?? 0) + 1 });
        } catch (failure) {
            showError(failure.message);
        } finally {
            requestingHint = false;
            if (!signal.aborted) refresh();
        }
    }, { signal });

    next.addEventListener('click', () => {
        stepStarted = progress[steps[index].id].finished_ms ?? viewedTime();
        index = steps.findIndex(({ id }) => outcome(progress[id]?.correct) === null);
        render(true);
    }, { signal });

    if (preview) {
        find('[data-complete]').addEventListener('click', (event) => {
            window.clearInterval(timer);
            find('[data-result-title]').textContent = 'Практику завершено';
            find('[data-progress-title]').textContent = 'Результат практики';
            event.currentTarget.hidden = true;
            find('[data-result-title]').focus();
        }, { signal });
    }

    function viewedTime() {
        return reader?.elapsed() ?? (preview ? performance.now() - started : Number(root.dataset.viewedMs));
    }

    function showTime() {
        const total = viewedTime();
        const checkedAt = progress[steps[index]?.id]?.finished_ms;
        clockLabel.textContent = index < 0 ? 'Час практики' : 'Час на завдання';
        clock.textContent = duration(index < 0 ? total : Math.max(0, (checkedAt ?? total) - stepStarted));
        totalTime.hidden = index < 0;
        totalTime.textContent = `Час практики ${duration(total)}`;
    }

    const timer = window.setInterval(showTime, 500);
    showTime();
    render();

    return () => {
        events.abort();
        window.clearInterval(timer);
        activity?.destroy();
    };
}
