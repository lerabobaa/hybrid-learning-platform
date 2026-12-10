export function mountTestBank(form) {
    const list = form.querySelector('[data-bank-questions]');
    const questionLimit = Number(form.dataset.questionLimit);
    const optionLimit = Number(form.dataset.optionLimit);
    const importStatus = form.querySelector('[data-bank-import-status]');
    let nextKey = list.children.length;

    function updateOptions(question) {
        const options = [...question.querySelectorAll('[data-bank-option]')];
        options.forEach((row, index) => {
            const radio = row.querySelector('input[type="radio"]');
            radio.value = index;
            radio.setAttribute('aria-label', `Правильний варіант ${index + 1}`);
            row.querySelector('[data-bank-remove-option]').disabled = options.length <= 2;
        });
        question.querySelector('[data-bank-add-option]').disabled = options.length >= optionLimit;
    }

    function updateList() {
        const questions = [...list.children];
        form.querySelector('[data-bank-count]').textContent = `(${questions.length})`;
        form.querySelector('[data-bank-add-question]').disabled = questions.length >= questionLimit;
        questions.forEach((question, index) => {
            question.querySelector('[data-bank-number]').textContent = index + 1;
            question.querySelector('[data-bank-remove-question]').disabled = questions.length <= 1;
            updateOptions(question);
        });
    }

    function fromTemplate(selector, key) {
        const template = document.createElement('template');
        template.innerHTML = form.querySelector(selector).innerHTML.replaceAll('__QUESTION__', key);
        return template.content.firstElementChild;
    }

    function addOption(question, value = '', selected = false) {
        const row = fromTemplate('[data-bank-option-template]', question.dataset.bankKey);
        row.querySelector('input[type="text"]').value = value;
        row.querySelector('input[type="radio"]').checked = selected;
        question.querySelector('[data-bank-options]').append(row);
        return row;
    }

    function addQuestion(data, open = false) {
        const question = fromTemplate('[data-bank-question-template]', nextKey++);
        if (data) {
            const [title, content] = question.querySelectorAll('[data-editor-input]');
            title.value = data.title;
            content.value = data.content;
            question.querySelector('[data-bank-options]').replaceChildren();
            data.options.forEach((option, index) => addOption(question, option, index + 1 === data.correct_option));
        }
        list.append(question);
        question.open = open;
        if (open) question.querySelector('[data-editor-input]').focus();
    }

    form.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        const question = button.closest('[data-bank-question]');

        if (button.hasAttribute('data-bank-add-question')) {
            addQuestion(null, true);
        } else if (button.hasAttribute('data-bank-remove-question')) {
            question.remove();
        } else if (button.hasAttribute('data-bank-add-option')) {
            addOption(question).querySelector('input[type="text"]').focus();
        } else if (button.hasAttribute('data-bank-remove-option')) {
            button.closest('[data-bank-option]').remove();
        } else {
            return;
        }
        updateList();
    });

    form.querySelector('[data-bank-import]').addEventListener('change', async (event) => {
        const file = event.target.files[0];
        if (!file) return;

        try {
            const questions = JSON.parse(await file.text());
            if (!Array.isArray(questions) || questions.length === 0) {
                throw new Error('Файл має містити масив питань.');
            }
            const first = list.children[0];
            const replaceBlank = list.children.length === 1 && !first.querySelector('[data-bank-id]').value
                && [...first.querySelectorAll('[data-editor-input], input[type="text"]')].every((input) => !input.value.trim());
            if (list.children.length + questions.length - Number(replaceBlank) > questionLimit) {
                throw new Error(`У банку може бути до ${questionLimit} питань.`);
            }

            for (const [index, question] of questions.entries()) {
                if (!question || ![question.title, question.content].every((value) => typeof value === 'string' && value.trim())
                    || !Array.isArray(question.options) || question.options.length < 2 || question.options.length > optionLimit
                    || !question.options.every((option) => typeof option === 'string' && option.trim())
                    || !Number.isInteger(question.correct_option) || question.correct_option < 1 || question.correct_option > question.options.length) {
                    throw new Error(`Перевірте заголовок, текст і варіанти відповіді в питанні ${index + 1}.`);
                }
            }

            if (replaceBlank) first.remove();
            questions.forEach((question) => addQuestion(question));
            updateList();
            importStatus.textContent = `Імпортовано питань: ${questions.length}.`;
            importStatus.classList.remove('text-error');
        } catch (error) {
            importStatus.textContent = error instanceof SyntaxError ? 'Не вдалося прочитати JSON.' : error.message;
            importStatus.classList.add('text-error');
        } finally {
            event.target.value = '';
        }
    });

    form.addEventListener('formdata', ({ formData }) => {
        const questions = [...list.children].map((question) => {
            const [title, content] = question.querySelectorAll('[data-editor-input]');
            const options = [...question.querySelectorAll('[data-bank-option]')];
            return {
                id: question.querySelector('[data-bank-id]').value || null,
                title: title.value,
                content: content.value,
                options: options.map((row) => row.querySelector('input[type="text"]').value),
                correct_option: options.findIndex((row) => row.querySelector('input[type="radio"]').checked),
            };
        });

        for (const key of new Set(formData.keys())) {
            if (key.startsWith('questions[')) formData.delete(key);
        }
        formData.set('question_bank', JSON.stringify(questions));
    });

    updateList();
}
