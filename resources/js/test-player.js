export function mountTestPlayer(root) {
    const questions = [...root.querySelectorAll('[data-test-question]')];
    const cells = [...root.querySelectorAll('[data-test-jump]')];
    const next = root.querySelector('[data-test-next]');
    const previous = root.querySelector('[data-test-previous]');
    const clock = document.getElementById('test-clock');
    const status = root.querySelector('[data-test-status]');
    const dialog = root.querySelector('[data-test-review-dialog]');
    const form = root.querySelector('[data-test-finish-form]');
    const csrf = form.elements._token.value;
    const pending = [];
    const deadline = performance.now() + Number(clock.dataset.seconds) * 1000;
    const lifetime = new AbortController();
    const { signal } = lifetime;
    let index = Number(root.dataset.index);
    let saving;
    let retry;
    let leaving = false;

    function tick() {
        const seconds = Math.max(0, Math.ceil((deadline - performance.now()) / 1000));
        const pad = (number) => String(number).padStart(2, '0');
        clock.textContent = `${pad(Math.floor(seconds / 60))}:${pad(seconds % 60)}`;
        if (seconds === 0 && !leaving) {
            leaving = true;
            location.replace(root.dataset.showUrl);
        }
    }

    function updateMapLabel(position) {
        const cell = cells[position];
        const answered = cell.dataset.answered === 'true' ? 'є відповідь' : 'без відповіді';
        const flagged = cell.dataset.flagged === 'true' ? ', повернутися пізніше' : '';
        cell.setAttribute('aria-label', `Питання ${position + 1}, ${answered}${flagged}`);
    }

    async function savePending() {
        if (saving) return saving;

        saving = (async () => {
            while (pending.length && !signal.aborted && !leaving) {
                status.textContent = 'Зберігаємо…';
                try {
                    const response = await fetch(root.dataset.saveUrl, {
                        method: 'PATCH',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify(pending[0]),
                        signal,
                    });
                    if (response.status === 401 || response.status === 404 || response.status === 419) {
                        leaving = true;
                        location.replace(root.dataset.showUrl);
                        return false;
                    }
                    if (!response.ok) throw new Error('Saving failed');
                    if ((await response.json()).finished) {
                        leaving = true;
                        location.replace(root.dataset.showUrl);
                        return false;
                    }

                    pending.shift();
                } catch {
                    if (signal.aborted) return false;
                    status.textContent = 'Не вдалося зберегти. Повторюємо…';
                    clearTimeout(retry);
                    retry = setTimeout(savePending, 2000);
                    return false;
                }
            }

            status.textContent = 'Відповіді зберігаються автоматично.';
            return !leaving;
        })();

        try {
            return await saving;
        } finally {
            saving = undefined;
        }
    }

    function queue(change) {
        pending.push({ index, ...change });
        savePending();
    }

    function openQuestion(position) {
        questions[index].hidden = true;
        cells[index].removeAttribute('aria-current');
        index = position;
        questions[index].hidden = false;
        cells[index].setAttribute('aria-current', 'step');
        previous.disabled = index === 0;
        next.textContent = index === questions.length - 1 ? 'Завершити' : 'Далі';
        questions[index].querySelector('h2').focus();
        queue({});
    }

    function review() {
        const unanswered = cells.filter((cell) => cell.dataset.answered === 'false').length;
        dialog.querySelector('[data-test-review-summary]').textContent = unanswered
            ? `Питань без відповіді: ${unanswered}. Їх буде зараховано як неправильні.`
            : 'Усі відповіді вибрано. Після завершення ви побачите результат.';
        dialog.showModal();
    }

    root.addEventListener('change', (event) => {
        if (!event.target.matches('input[type="radio"]')) return;
        cells[index].dataset.answered = 'true';
        updateMapLabel(index);
        queue({ option: Number(event.target.value) });
    }, { signal });

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button.hasAttribute('data-test-flag')) {
            const flag = button.getAttribute('aria-pressed') !== 'true';
            button.setAttribute('aria-pressed', String(flag));
            cells[index].dataset.flagged = String(flag);
            updateMapLabel(index);
            queue({ flag });
        } else if (button.hasAttribute('data-test-jump')) {
            openQuestion(Number(button.dataset.testJump));
        } else if (button === previous && index > 0) {
            openQuestion(index - 1);
        } else if (button === next && index < questions.length - 1) {
            openQuestion(index + 1);
        } else if (button === next || button.hasAttribute('data-test-review')) {
            review();
        } else if (button.hasAttribute('data-test-cancel')) {
            dialog.close();
        }
    }, { signal });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = event.submitter;
        if (button) button.disabled = true;
        if (await savePending()) {
            leaving = true;
            form.submit();
        } else {
            if (button) button.disabled = false;
            dialog.close();
        }
    }, { signal });

    const exit = document.querySelector('[data-test-exit]');
    exit.addEventListener('click', async (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (await savePending()) {
            leaving = true;
            location.assign(exit.href);
        }
    }, { signal });

    cells.forEach((_, position) => updateMapLabel(position));
    tick();
    const interval = setInterval(tick, 250);

    return () => {
        lifetime.abort();
        clearInterval(interval);
        clearTimeout(retry);
    };
}
