export function mountSkillTagsEditor(root) {
    const list = root.querySelector('[data-skill-list]');
    const input = root.querySelector('[data-skill-input]');
    const addButton = root.querySelector('[data-skill-add]');
    const status = root.querySelector('[data-skill-status]');
    const template = root.querySelector('[data-skill-template]');
    const limit = Number(root.dataset.skillLimit);
    const form = root.closest('form');

    const tags = () => [...list.querySelectorAll('[data-skill-tag]')];
    const key = (name) => name.toLocaleLowerCase('uk');

    function say(message) {
        status.textContent = message;
        status.hidden = !message;
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    }

    function update() {
        const count = tags().length;
        list.hidden = count === 0;
        addButton.disabled = count >= limit;
    }

    function add() {
        const name = input.value.replace(/\s+/g, ' ').trim();
        if (!name) return true;

        const existing = tags().find((tag) => key(tag.querySelector('[data-skill-name]').textContent) === key(name));
        if (existing) {
            input.value = '';
            say(`Навичку «${existing.querySelector('[data-skill-name]').textContent}» вже додано.`);
            return true;
        }
        if (tags().length >= limit) {
            say(`Можна додати до ${limit} навичок.`);
            return false;
        }

        const tag = template.content.firstElementChild.cloneNode(true);
        tag.querySelector('[data-skill-name]').textContent = name;
        tag.querySelector('input').value = name;
        tag.querySelector('[data-skill-remove]').setAttribute('aria-label', `Прибрати навичку «${name}»`);
        list.append(tag);
        input.value = '';
        say('');
        update();

        return true;
    }

    function onKeydown(event) {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            add();
        } else if (event.key === 'Backspace' && !input.value && tags().length) {
            tags().at(-1).querySelector('[data-skill-remove]').focus();
        }
    }

    function onClick(event) {
        const remove = event.target.closest('[data-skill-remove]');
        if (remove && list.contains(remove)) {
            remove.closest('[data-skill-tag]').remove();
            say('');
            update();
            input.focus();
        } else if (event.target.closest('[data-skill-add]')) {
            add();
            input.focus();
        }
    }

    // A name typed but not yet added still counts when the form is saved.
    function onSubmit(event) {
        if (!add()) {
            event.preventDefault();
            input.focus();
        }
    }

    input.addEventListener('keydown', onKeydown);
    root.addEventListener('click', onClick);
    form?.addEventListener('submit', onSubmit);
    update();

    return () => {
        input.removeEventListener('keydown', onKeydown);
        root.removeEventListener('click', onClick);
        form?.removeEventListener('submit', onSubmit);
    };
}
