// Renders LaTeX in MATH AI pages ([data-mathai-math]) on page load, after wire:navigate and after Livewire updates.
let renderMath;
let scheduled = false;

async function renderAll() {
    scheduled = false;
    const elements = document.querySelectorAll('[data-mathai-math]');
    if (!elements.length) return;
    renderMath ??= (await import('./theory-math.js')).renderTheoryMath;
    for (const element of elements) renderMath(element);
}

export function scheduleMathAiRender() {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(renderAll);
}

document.addEventListener('DOMContentLoaded', scheduleMathAiRender);
document.addEventListener('livewire:navigated', scheduleMathAiRender);
let hooked = false;
function hookLivewire() {
    if (hooked || !window.Livewire?.hook) return;
    hooked = true;
    window.Livewire.hook('morphed', scheduleMathAiRender);
}

document.addEventListener('livewire:init', hookLivewire);
hookLivewire();
