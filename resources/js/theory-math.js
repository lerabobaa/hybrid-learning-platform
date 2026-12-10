import renderMathInElement from 'katex/contrib/auto-render';
import 'katex/dist/katex.min.css';

export function renderTheoryMath(element) {
    renderMathInElement(element, {
        delimiters: [
            { left: '$$', right: '$$', display: true },
            { left: '\\[', right: '\\]', display: true },
            { left: '\\(', right: '\\)', display: false },
            { left: '$', right: '$', display: false },
        ],
        ignoredClasses: ['katex'],
        throwOnError: false,
        trust: false,
        maxSize: 25,
    });
}
