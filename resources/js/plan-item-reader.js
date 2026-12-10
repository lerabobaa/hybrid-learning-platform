const minutesFormat = new Intl.NumberFormat('uk', { style: 'unit', unit: 'minute', unitDisplay: 'long' });
const secondsFormat = new Intl.NumberFormat('uk', { style: 'unit', unit: 'second', unitDisplay: 'long' });

function formatViewingTime(viewedMs) {
    const totalSeconds = Math.floor(viewedMs / 1000);
    if (totalSeconds === 0) return 'менше секунди';

    const minutes = Math.floor(totalSeconds / 60);
    const seconds = totalSeconds % 60;

    if (minutes === 0) return secondsFormat.format(seconds);
    if (seconds === 0) return minutesFormat.format(minutes);

    return `${minutesFormat.format(minutes)} ${secondsFormat.format(seconds)}`;
}

function trackingToken() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

export function mountPlanItemReader(root, flushProgress) {
    const events = new AbortController();
    const { signal } = events;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const dialog = root.querySelector('[data-reading-dialog]');
    const viewedTime = dialog?.querySelector('[data-viewed-time]');
    const recommendedTime = dialog?.querySelector('[data-recommended-time]');
    const completeButton = root.querySelector('[data-complete]');
    const confirmButton = root.querySelector('[data-confirm]');
    const status = root.querySelector('[data-reading-status]');
    const clock = root.querySelector('[data-reading-clock]');
    const planUrl = new URL(root.dataset.planUrl, window.location.href);
    const attempt = root.dataset.practiceAttempt;
    const step = root.dataset.theoryStep;
    let active = null;
    let lastReport = Promise.resolve();
    let completed = false;
    let elapsedMs = Number(root.dataset.viewedMs ?? 0);

    function post(url, data) {
        return fetch(url, {
            method: 'POST',
            keepalive: true,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                ...(attempt && { 'X-Practice-Attempt': attempt }),
            },
            body: JSON.stringify(step ? { ...data, step } : data),
        }).then((response) => {
            if (!response.ok) throw new Error('Plan item progress request failed');
            return response;
        });
    }

    function begin(session) {
        session.started ??= session.previous.then(() => post(root.dataset.trackUrl, { token: session.token }))
            .catch((error) => {
                session.started = null;
                throw error;
            });

        return session.started;
    }

    function resume() {
        if (completed || active || document.visibilityState !== 'visible') return;

        active = {
            token: trackingToken(),
            since: performance.now(),
            previous: lastReport,
        };

        begin(active).catch(() => {});
    }

    function readingData(session) {
        const end = session.endedAt ?? performance.now();
        return { token: session.token, visible_ms: Math.round(end - session.since) };
    }

    async function report(session, data) {
        await begin(session);
        await post(root.dataset.trackUrl, data);
    }

    function pause() {
        if (!active) return;

        active.endedAt = performance.now();
        const data = readingData(active);
        elapsedMs += data.visible_ms;
        lastReport = report(active, data).catch(() => {});
        active = null;
    }

    async function complete(confirmed) {
        if (completeButton.disabled) return;

        resume();
        if (!active) return;

        completeButton.disabled = true;
        if (confirmButton) confirmButton.disabled = true;
        status.hidden = true;

        try {
            await flushProgress?.();
            const session = active;
            if (!session) return;
            await begin(session);
            const response = await post(root.dataset.completeUrl, { ...readingData(session), confirmed });
            const result = await response.json();
            if (signal.aborted) return;

            if (result.confirmation_required) {
                if (viewedTime && recommendedTime) {
                    viewedTime.textContent = formatViewingTime(result.viewed_ms);
                    recommendedTime.textContent = minutesFormat.format(result.expected_minutes);
                }
                dialog?.showModal();
            } else {
                completed = true;
                active = null;
                window.location.assign(root.dataset.summaryUrl || result.url);
            }
        } catch {
            status.textContent = 'Не вдалося зберегти прогрес. Спробуйте ще раз.';
            status.hidden = false;
        } finally {
            if (!completed) completeButton.disabled = false;
            if (confirmButton) confirmButton.disabled = false;
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') resume();
        else pause();
    }, { signal });
    document.addEventListener('livewire:navigate', (event) => {
        const { url, history } = event.detail;
        const withinTheory = step && url.pathname === window.location.pathname;
        if (history || url.origin !== planUrl.origin || (url.pathname !== planUrl.pathname && !withinTheory)) return;

        event.preventDefault();
        pause();
        // Fetch the plan after the final report so its totals include this visit.
        lastReport.then(() => {
            if (!signal.aborted) window.location.assign(url.href);
        });
    }, { signal });
    window.addEventListener('pagehide', pause, { signal });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) window.location.reload();
    }, { signal });
    completeButton.addEventListener('click', () => complete(false), { signal });
    confirmButton?.addEventListener('click', () => {
        dialog.close();
        complete(true);
    }, { signal });
    const heartbeat = window.setInterval(() => {
        if (active) report(active, readingData(active)).catch(() => {});
    }, 10_000);

    function elapsed() {
        return elapsedMs + (active ? readingData(active).visible_ms : 0);
    }

    const clockTimer = clock ? window.setInterval(() => {
        const seconds = Math.floor(elapsed() / 1000);
        clock.textContent = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
    }, 500) : undefined;

    resume();

    return {
        elapsed,
        sync: () => active ? report(active, readingData(active)) : lastReport,
        destroy() {
            pause();
            events.abort();
            window.clearInterval(heartbeat);
            window.clearInterval(clockTimer);
        },
    };
}
