/**
 * Listado de bailarines: confirmaciones y modales visuales.
 */

import { enhanceSelect } from './students-form.js';
import { closeModal, initFlashModal, initModalDismiss, openModal } from '../ui/modal.js';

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

export function initStudentList() {
    document.querySelectorAll('select').forEach(enhanceSelect);
    initModalDismiss();
    initFlashModal();
    initRetireModals();
}
