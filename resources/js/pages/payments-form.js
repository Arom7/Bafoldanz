/**
 * Formulario de registro de pago.
 * Muestra la mensualidad vigente del bailarín seleccionado; el monto real
 * lo resuelve el backend a partir de `students.fee`.
 */
import { enhanceSelect } from './students-form.js';

export function initPaymentForm() {
    const form = document.querySelector('[data-payment-form]');
    if (!form) return;

    form.querySelectorAll('select').forEach(enhanceSelect);

    const student = document.getElementById('ticket_id');
    const fee = document.getElementById('payment-fee');

    const syncFee = () => {
        if (!student || !fee) return;

        const option = student.selectedOptions[0];
        fee.value = option?.value ? (option.dataset.fee ?? '') : '';
    };

    student?.addEventListener('change', syncFee);

    syncFee();
}
