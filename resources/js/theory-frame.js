import { renderTheoryMath } from './theory-math.js';
import katexStyles from 'katex/dist/katex.min.css?inline';

const baseStyles = `
    html { color: #181b24; font: 16px/1.65 Inter, system-ui, sans-serif; }
    body { margin: 0; }
    #theory-frame-content { display: flow-root; overflow-wrap: anywhere; }
    #theory-frame-content > :first-child { margin-block-start: 0; }
    #theory-frame-content > :last-child { margin-block-end: 0; }
    img { max-width: 100%; height: auto; }
    video, iframe { max-width: 100%; }
    table, pre, .katex-display { max-width: 100%; overflow: auto; }
`;

function scriptValue(value) {
    return JSON.stringify(value ?? '').replaceAll('<', '\\u003c');
}

function initTheoryFrame(css, javascript) {
    const style = document.createElement('style');
    style.textContent = css;
    document.head.append(style);

    const script = document.createElement('script');
    script.textContent = javascript;
    document.body.append(script);

    const content = document.getElementById('theory-frame-content');
    new ResizeObserver(() => {
        parent.postMessage({ type: 'theory:resize', height: Math.ceil(content.getBoundingClientRect().height) }, '*');
    }).observe(content);
}

export function mountTheoryFrame(slot, { html, css, javascript, title }) {
    const template = document.createElement('template');
    template.innerHTML = html;
    renderTheoryMath(template.content);

    const frame = document.createElement('iframe');
    frame.title = title;
    frame.className = 'theory-step-frame';
    frame.setAttribute('sandbox', 'allow-scripts');
    frame.referrerPolicy = 'no-referrer';

    const events = new AbortController();
    window.addEventListener('message', ({ source, origin, data }) => {
        if (source !== frame.contentWindow || origin !== 'null' || data?.type !== 'theory:resize') return;
        if (Number.isFinite(data.height)) frame.style.height = `${Math.min(1600, Math.max(64, data.height))}px`;
    }, { signal: events.signal });

    frame.srcdoc = `<!doctype html>
<html lang="uk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src https: http: data:; font-src https: http: data:; frame-src https://www.youtube.com https://www.youtube-nocookie.com; base-uri 'none'; form-action 'none'">
</head>
<body><div id="theory-frame-content">${template.innerHTML}</div>
<script>
(${initTheoryFrame.toString()})(${scriptValue(`${baseStyles}\n${katexStyles}\n${css ?? ''}`)}, ${scriptValue(javascript)});
</script>
</body></html>`;
    slot.replaceChildren(frame);

    return () => {
        events.abort();
        frame.remove();
    };
}
