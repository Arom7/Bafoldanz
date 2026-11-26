/**
 * Listado de bailarines: confirmaciones y modales visuales.
 */

import { enhanceSelect } from './students-form.js';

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

function closeModal() {
    const { root } = getModal();
    if (!root || root.hidden) return;
    root.hidden = true;
    root.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('overflow-hidden');
    if (lastFocus instanceof HTMLElement) lastFocus.focus();
}

function openModal({ type = 'info', title, message, details = [], actions = [] }) {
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

    modal.actions.replaceChildren();

    actions.forEach(({ label, className, onClick, autofocus }) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        button.addEventListener('click', onClick);
        if (autofocus) button.dataset.autofocus = 'true';
        modal.actions.append(button);
    });

    modal.root.hidden = false;
    modal.root.setAttribute('aria-hidden', 'false');
    document.body.classList.add('overflow-hidden');
    (modal.actions.querySelector('[data-autofocus="true"]') || modal.actions.querySelector('button'))?.focus();
}

function initFlashModal() {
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

function initRetireModals() {
    document.querySelectorAll('[data-retire-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                form.dataset.confirmed = 'false';
                return;
            }

            event.preventDefault();
            const name = form.dataset.studentName || 'este bailarín';
            openModal({
                type: 'warning',
                title: 'Retirar bailarín',
                message: `¿Retirar a ${name}? Se conservarán sus datos y podrás reactivarlo después.`,
                actions: [
                    { label: 'Cancelar', className: 'btn-secondary', onClick: closeModal },
                    {
                        label: 'Sí, retirar',
                        className: 'btn-primary',
                        autofocus: true,
                        onClick: () => {
                            form.dataset.confirmed = 'true';
                            closeModal();
                            form.submit();
                        },
                    },
                ],
            });
        });
    });
}

function initModalDismiss() {
    const { root } = getModal();
    if (!root || root.dataset.bound === 'true') return;
    root.dataset.bound = 'true';
    root.querySelectorAll('[data-ui-modal-close]').forEach((el) => el.addEventListener('click', closeModal));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !root.hidden) closeModal();
    });
}

export function initStudentList() {
    document.querySelectorAll('select').forEach(enhanceSelect);
    initModalDismiss();
    initFlashModal();
    initRetireModals();
}
