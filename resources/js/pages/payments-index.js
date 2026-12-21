/**
 * Listado de pagos: confirmación de anulación con motivo opcional en el
 * modal compartido del layout.
 */
import { closeModal, openModal } from '../ui/modal.js';

function initVoidPaymentModals() {
    document.querySelectorAll('[data-void-payment-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                form.dataset.confirmed = 'false';
                return;
            }

            event.preventDefault();
            const student = form.dataset.studentName || 'este bailarín';
            const month = form.dataset.paymentMonth || '';

            const field = document.createElement('div');
            field.className = 'mt-4 flex flex-col gap-1.5';

            const label = document.createElement('label');
            label.htmlFor = 'void-reason';
            label.className = 'text-xs font-semibold text-text';
            label.textContent = 'Motivo (opcional)';

            const textarea = document.createElement('textarea');
            textarea.id = 'void-reason';
            textarea.rows = 3;
            textarea.maxLength = 255;
            textarea.placeholder = 'Ej. cobro duplicado';
            textarea.className =
                'field-focus-border w-full rounded-xl border border-border bg-input px-3 py-2 font-body text-sm text-text';

            field.append(label, textarea);

            openModal({
                type: 'warning',
                title: 'Anular pago',
                message: `¿Anular el pago de ${student}${month ? ` de ${month}` : ''}? El saldo del ticket quedará en 0 y el bailarín pasará a baja.`,
                details: ['El reembolso se calcula manualmente.'],
                content: field,
                actions: [
                    { label: 'Cancelar', className: 'btn-secondary', onClick: closeModal },
                    {
                        label: 'Sí, anular',
                        className: 'btn-primary',
                        autofocus: true,
                        onClick: () => {
                            form.querySelector('[name="void_reason"]').value = textarea.value.trim();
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

export function initPaymentsIndex() {
    initVoidPaymentModals();
}
