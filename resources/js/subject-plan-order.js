export function mountSubjectPlanOrder(list) {
    const status = list.nextElementSibling;
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    let dragged;
    let markedTarget;
    let saving = false;

    function markTarget(target, placement) {
        markedTarget?.removeAttribute('data-plan-drop');
        markedTarget = target;
        if (target) target.dataset.planDrop = placement;
    }

    function clearDrag() {
        markTarget();
        dragged?.removeAttribute('data-plan-dragging');
        dragged = undefined;
    }

    function dropTarget(event) {
        const row = event.target.closest('[data-plan-order-item]');
        return dragged && row?.parentElement === list && row !== dragged ? row : null;
    }

    function placementFor(target) {
        return dragged.compareDocumentPosition(target) & Node.DOCUMENT_POSITION_FOLLOWING ? 'after' : 'before';
    }

    async function move(item, target, placement) {
        if (saving) return;
        saving = true;
        list.setAttribute('aria-busy', 'true');
        status.removeAttribute('data-error');
        status.textContent = 'Зберігаємо порядок…';

        try {
            const response = await fetch(list.dataset.planOrder, {
                method: 'PATCH',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ item: item.dataset.planOrderItem, target: target.dataset.planOrderItem, placement }),
            });
            if (!response.ok) throw new Error();

            const { order } = await response.json();
            const rows = new Map(Array.from(list.children, (row) => [Number(row.dataset.planOrderItem), row]));
            if (order.length !== rows.size || order.some((id) => !rows.has(id))) {
                status.textContent = 'Порядок збережено. Оновіть сторінку, щоб побачити актуальний план.';
                return;
            }

            const focused = list.contains(document.activeElement) ? document.activeElement : null;
            order.forEach((id, index) => {
                const row = rows.get(id);
                row.querySelector('[data-plan-position]').textContent = `${index + 1}.`;
                row.querySelector('[data-plan-move="up"]').disabled = index === 0;
                row.querySelector('[data-plan-move="down"]').disabled = index === order.length - 1;
                list.append(row);
            });
            const nextFocus = focused?.disabled ? focused.parentElement.querySelector('button:enabled') : focused;
            nextFocus?.focus({ preventScroll: true });
            status.textContent = 'Порядок збережено.';
        } catch {
            status.setAttribute('data-error', '');
            status.textContent = 'Не вдалося зберегти порядок. Оновіть сторінку й спробуйте ще раз.';
        } finally {
            saving = false;
            list.removeAttribute('aria-busy');
        }
    }

    list.addEventListener('dragstart', (event) => {
        const handle = event.target.closest('[data-plan-drag]');
        if (!handle || saving) {
            event.preventDefault();
            return;
        }

        dragged = handle.closest('[data-plan-order-item]');
        const bounds = dragged.getBoundingClientRect();
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragged.dataset.planOrderItem);
        event.dataTransfer.setDragImage(dragged, event.clientX - bounds.left, event.clientY - bounds.top);
        dragged.setAttribute('data-plan-dragging', '');
    });

    list.addEventListener('dragover', (event) => {
        const target = dropTarget(event);
        if (!target) {
            markTarget();
            return;
        }

        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        const placement = placementFor(target);
        if (markedTarget !== target || target.dataset.planDrop !== placement) markTarget(target, placement);
    });

    list.addEventListener('dragleave', (event) => {
        if (!list.contains(event.relatedTarget)) markTarget();
    });

    list.addEventListener('drop', (event) => {
        const target = dropTarget(event);
        if (!target) return;

        event.preventDefault();
        move(dragged, target, placementFor(target));
        clearDrag();
    });

    list.addEventListener('dragend', clearDrag);

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-plan-move]');
        if (!button) return;

        const item = button.closest('[data-plan-order-item]');
        const up = button.dataset.planMove === 'up';
        const target = up ? item.previousElementSibling : item.nextElementSibling;
        if (target) move(item, target, up ? 'before' : 'after');
    });
}
