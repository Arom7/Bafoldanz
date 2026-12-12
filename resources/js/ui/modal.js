/**
 * Modal compartido del layout (`#ui-modal`).
 *
 * Centraliza la apertura, el cierre y el contenido dinámico para que las
 * páginas no dupliquen la lógica del diálogo.
 */

let lastFocus = null;

function getModal() {
    return {
        root: document.getElementById('ui-modal'),
        icon: document.getElementById('ui-modal-icon'),
        iconGlyph: document.querySelector('#ui-modal-icon .material-symbols-outlined'),
        title: document.getElementById('ui-modal-title'),
        message: document.getElementById('ui-modal-message'),
        actions: document.getElementById('ui-modal-actions'),
    };
}

export function closeModal() {
    const { root } = getModal();
    if (!root || root.hidden) return;
    root.hidden = true;
    root.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');
    if (lastFocus instanceof HTMLElement) lastFocus.focus();
}

/**
 * Abre el modal del layout.
 *
 * `content` acepta uno o varios nodos que se insertan después del mensaje
 * (por ejemplo, un selector). `onMount` recibe los botones por nombre para
 * habilitarlos o deshabilitarlos según la interacción.
 */
export function openModal({
    type = 'info',
    title,
    message,
    details = [],
    content = null,
    actions = [],
    onMount,
}) {
    const modal = getModal();
    if (!modal.root) return;

    lastFocus = document.activeElement;
    const icons = { success: 'check_circle', error: 'error', warning: 'warning', info: 'info' };
    const variants = { success: 'success', error: 'danger', warning: 'warning', info: 'warning' };
    modal.icon.className = `ui-modal-icon ui-modal-icon-${variants[type] || 'warning'}`;
    modal.iconGlyph.textContent = icons[type] || icons.info;
    modal.title.textContent = title;

    modal.message.replaceChildren();
    if (message) {
        const paragraph = document.createElement('p');
        paragraph.textContent = message;
        modal.message.append(paragraph);
    }
    if (Array.isArray(details) && details.length) {
        const list = document.createElement('ul');
        list.className = 'ui-modal-list';
        details.forEach((detail) => {
            const item = document.createElement('li');
            item.textContent = detail;
            list.append(item);
        });
        modal.message.append(list);
    }
    if (content) {
        const nodes = Array.isArray(content) ? content : [content];
        nodes.forEach((node) => {
            if (node instanceof Node) modal.message.append(node);
        });
    }

    modal.actions.replaceChildren();
    const actionButtons = new Map();

    actions.forEach(({ label, className, onClick, autofocus = false, disabled = false, name }) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        button.disabled = Boolean(disabled);
        if (typeof onClick === 'function') button.addEventListener('click', onClick);
        if (autofocus) button.dataset.autofocus = 'true';
        if (name) actionButtons.set(name, button);
        modal.actions.append(button);
    });

    modal.root.hidden = false;
    modal.root.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');

    onMount?.({ message: modal.message, actions: actionButtons });

    const autofocus = modal.actions.querySelector('[data-autofocus="true"]:not(:disabled)');
    (autofocus || modal.actions.querySelector('button:not(:disabled)'))?.focus();
}

export function initModalDismiss() {
    const { root } = getModal();
    if (!root || root.dataset.bound === 'true') return;
    root.dataset.bound = 'true';
    root.querySelectorAll('[data-ui-modal-close]').forEach((el) => el.addEventListener('click', closeModal));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !root.hidden) closeModal();
    });
}

export function initFlashModal() {
    const dataEl = document.getElementById('flash-modal-data');
    const raw = dataEl?.dataset.flashModal;
    if (!raw) return;

    try {
        const payload = JSON.parse(raw);
        openModal({
            type: payload.type,
            title: payload.title,
            message: payload.message,
            details: payload.details,
            actions: [{ label: 'Entendido', className: 'btn-primary', onClick: closeModal, autofocus: true }],
        });
    } catch {
        // Si el payload no es válido, no bloqueamos la interfaz.
    }
}
