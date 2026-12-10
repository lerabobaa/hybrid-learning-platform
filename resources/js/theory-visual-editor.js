import { Jodit } from 'jodit';
import 'jodit/es2021/jodit.min.css';

export function createVisualEditor(textarea, { csrf, uploadUrl, onChange }) {
    const instance = Jodit.make(textarea, {
        language: 'ua',
        minHeight: 320,
        toolbarAdaptive: false,
        showCharsCounter: false,
        showWordsCounter: false,
        showXPathInStatusbar: false,
        disablePlugins: ['source', 'video', 'paste-storage', 'paste-from-word'],
        defaultActionOnPaste: 'insert_only_text',
        askBeforePasteHTML: false,
        askBeforePasteFromWord: false,
        beautifyHTML: false,
        buttons: [
            'paragraph', 'bold', 'italic', 'underline', 'strikethrough', 'brush',
            'fontsize', 'ul', 'ol', 'align', 'table', 'link', 'image', 'hr', 'undo', 'redo',
        ],
        cleanHTML: {
            denyTags: 'script,style,object,embed,link,meta',
            removeEmptyElements: false,
        },
        uploader: {
            url: uploadUrl,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            filesVariableName: () => 'image',
            imagesExtensions: ['png', 'jpg', 'jpeg', 'webp', 'gif'],
            isSuccess: (response) => Boolean(response.url),
            getMessage: (response) => response.errors?.image?.[0] ?? 'Не вдалося завантажити зображення.',
            process: ({ url }) => ({ baseurl: '', items: [{ file: url, isImage: true }] }),
        },
    });

    instance.editor.setAttribute('role', 'textbox');
    instance.editor.setAttribute('aria-label', textarea.getAttribute('aria-label'));
    instance.editor.setAttribute('aria-multiline', 'true');
    instance.events.on('change', onChange);

    return instance;
}
