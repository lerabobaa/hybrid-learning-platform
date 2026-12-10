import activityStyles from './practice-activity.css?inline';

const MAX_PROGRESS_BYTES = 65_536;

// This function runs inside the sandbox, before any exercise code.
function connectPractice(maxBytes, step) {
    const { port1, port2 } = new MessageChannel();
    const pending = new Map();
    let nextId = 0;

    function request(method, json, result) {
        return new Promise((resolve, reject) => {
            const id = ++nextId;
            pending.set(id, { resolve, reject });
            port1.postMessage({ id, method, json, result });
        });
    }

    port1.onmessage = ({ data }) => {
        const entry = pending.get(data.id);
        if (!entry) return;

        pending.delete(data.id);
        if (data.error) entry.reject(new Error(data.error));
        else entry.resolve(data.json);
    };

    window.practice = Object.freeze({
        ...(step && {
            step: Object.freeze(step),
            async submit(correct, feedback = '') {
                if (typeof correct !== 'boolean' || typeof feedback !== 'string' || feedback.length > 600) {
                    throw new TypeError('Передайте true або false та короткий текст пояснення.');
                }
                await request('submit', undefined, { correct, feedback });
            },
        }),
        async load() {
            return JSON.parse(await request('load'));
        },
        async save(value, result) {
            const json = JSON.stringify(value);
            if (json === undefined) throw new TypeError('Передайте значення у форматі JSON.');
            if (new TextEncoder().encode(json).length > maxBytes) throw new Error('Розмір JSON перевищує 64 КБ.');
            await request('save', json, result);
        },
    });

    if (step) {
        document.addEventListener('DOMContentLoaded', () => {
            const activity = document.querySelector('[data-activity-root]');
            const observer = new ResizeObserver(() => {
                port1.postMessage({ method: 'resize', height: Math.ceil(activity.getBoundingClientRect().height) });
            });
            observer.observe(activity);
        }, { once: true });
    }

    window.parent.postMessage('practice:connect', '*', [port2]);
}

function scriptString(value) {
    return JSON.stringify(value ?? '').replaceAll('<', '\\u003c');
}

function practiceDocument({ html, css, javascript }, step) {
    return `<!doctype html>
${step ? '<html lang="uk"><head>' : ''}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<script>
(() => {
    (${connectPractice.toString()})(${MAX_PROGRESS_BYTES}, ${scriptString(step)});
    const style = document.createElement('style');
    style.textContent = ${scriptString(step ? `${activityStyles}\n${css ?? ''}` : css)};
    document.head.append(style);
})();
</script>
${step ? '</head><body><div data-activity-root>' : ''}
${html ?? ''}
${step ? '</div>' : ''}
<script>
(() => {
    const script = document.createElement('script');
    script.textContent = ${scriptString(javascript)};
    document.currentScript.after(script);
})();
</script>
${step ? '</body></html>' : ''}`;
}

export function mountPracticeFrame(frame, code, { progressUrl, attempt, step, draft, onSubmit } = {}) {
    const events = new AbortController();
    let port;
    let progress = draft?.get(step?.id) ?? 'null';
    let lastRequest = Promise.resolve();
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    async function requestProgress(method, json, result) {
        if (method === 'submit') {
            const { correct, feedback } = result ?? {};
            if (!step || typeof correct !== 'boolean' || typeof feedback !== 'string' || feedback.length > 600) {
                throw new TypeError('Некоректний результат завдання.');
            }
            await onSubmit(correct, feedback);
            return;
        }

        const saving = method === 'save';
        const scored = saving && result !== undefined;

        if (saving) {
            if (typeof json !== 'string' || new TextEncoder().encode(json).length > MAX_PROGRESS_BYTES) {
                throw new Error('Використовуйте JSON розміром до 64 КБ.');
            }
            JSON.parse(json);
        }

        if (scored) {
            if (step) throw new Error('Для перевірки завдання використовуйте practice.submit().');
            const { score, maxScore } = result ?? {};
            const isScore = (value) => Number.isFinite(value) && /^\d+(\.\d{1,4})?$/.test(String(value));
            if (!isScore(score) || !isScore(maxScore) || maxScore <= 0 || maxScore > 1_000_000 || score > maxScore) {
                throw new TypeError('Передайте бал і додатний максимальний бал, з точністю до 4 знаків після коми.');
            }
        }

        if (!progressUrl) {
            if (method === 'load') return progress;
            progress = json;
            draft?.set(step.id, json);
            return;
        }

        const response = await fetch(progressUrl, {
            method: scored ? 'PATCH' : saving ? 'PUT' : 'GET',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Practice-Attempt': attempt,
                ...(step && { 'X-Practice-Step': step.id }),
            },
            body: scored ? JSON.stringify({ progress: json, score: result.score, maxScore: result.maxScore }) : json,
        });

        if (response.status === 409) throw new Error('Спробу вже змінено. Оновіть сторінку.');
        if (!response.ok) throw new Error('Не вдалося отримати або зберегти прогрес. Спробуйте ще раз.');
        if (method === 'load') return response.text();
    }

    window.addEventListener('message', (event) => {
        if (port || event.source !== frame.contentWindow || event.origin !== 'null'
            || event.data !== 'practice:connect' || !event.ports[0]) return;

        port = event.ports[0];
        port.onmessage = ({ data }) => {
            if (step && data?.method === 'resize' && Number.isFinite(data.height)) {
                frame.style.height = `${Math.min(1280, Math.max(48, data.height))}px`;
                return;
            }
            if (!['load', 'save', 'submit'].includes(data?.method)) return;

            const { id, method, json, result } = data;
            // Keep reads and writes in the order the exercise requested them.
            lastRequest = lastRequest.catch(() => {}).then(() => requestProgress(method, json, result));
            lastRequest.then(
                (value) => port.postMessage({ id, json: value }),
                (error) => port.postMessage({ id, error: error.message }),
            );
        };
    }, { signal: events.signal });

    frame.srcdoc = practiceDocument(code, step);

    return {
        flush: () => lastRequest,
        destroy() {
            events.abort();
            port?.close();
            frame.removeAttribute('srcdoc');
        },
    };
}

