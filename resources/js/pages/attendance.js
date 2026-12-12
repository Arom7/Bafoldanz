/**
 * Control de asistencia: acciones de marca y preparación del formulario de
 * filtros.
 *
 * El filtrado, la búsqueda y la paginación se siguen resolviendo en backend;
 * este módulo solo arma la query del formulario, sincroniza el estado visual
 * de las pills/chips y abre la corrección en el modal del layout.
 */

import { closeModal, initModalDismiss, openModal } from '../ui/modal.js';

const SEARCH_DEBOUNCE_MS = 400;

/**
 * Tipos destino de una corrección. La reposición (`R`) no se corrige: se
 * registra desde el flujo que resuelve la falta justificada.
 */
const CORRECTION_OPTIONS = [
    {
        code: 'P',
        label: 'Presente',
        icon: 'check_circle',
        tone: 'peer-checked:border-tertiary/60 peer-checked:bg-tertiary/10 peer-checked:text-tertiary',
    },
    {
        code: 'F',
        label: 'Falta injustificada',
        icon: 'block',
        tone: 'peer-checked:border-danger/60 peer-checked:bg-danger/10 peer-checked:text-danger',
    },
    {
        code: 'J',
        label: 'Falta justificada',
        icon: 'edit_calendar',
        tone: 'peer-checked:border-secondary/60 peer-checked:bg-secondary/10 peer-checked:text-secondary',
    },
    {
        code: 'H',
        label: 'Feriado',
        icon: 'celebration',
        tone: 'peer-checked:border-warning/60 peer-checked:bg-warning/10 peer-checked:text-warning',
    },
    {
        code: 'S',
        label: 'Suspendida',
        icon: 'pause_circle',
        tone: 'peer-checked:border-border peer-checked:bg-surface peer-checked:text-white',
    },
];

/**
 * Construye el selector visual de tipos para el modal. El tipo vigente se
 * omite porque la corrección al mismo tipo no es válida en el dominio.
 */
function buildCorrectionContent(currentCode) {
    const wrapper = document.createElement('div');
    wrapper.className = 'flex flex-col gap-2';

    const hint = document.createElement('p');
    hint.className = 'text-[12px] text-muted';
    hint.textContent = 'Selecciona el nuevo estado de la marca del día.';
    wrapper.append(hint);

    const grid = document.createElement('div');
    grid.className = 'grid grid-cols-2 gap-2';

    CORRECTION_OPTIONS.forEach((option) => {
        if (option.code === currentCode) return;

        const label = document.createElement('label');
        label.className = 'block cursor-pointer';

        const input = document.createElement('input');
        input.type = 'radio';
        input.name = 'attendance_type_code';
        input.value = option.code;
        input.className = 'peer sr-only';

        const face = document.createElement('span');
        face.className = `flex items-center gap-1.5 rounded-xl border border-border bg-surface-alt px-3 py-2 text-[12px] font-semibold text-muted transition-colors hover:border-border/80 peer-focus-visible:ring-2 peer-focus-visible:ring-primary/60 ${option.tone}`;

        const icon = document.createElement('span');
        icon.className = 'material-symbols-outlined text-[16px]';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = option.icon;

        face.append(icon, document.createTextNode(option.label));
        label.append(input, face);
        grid.append(label);
    });

    wrapper.append(grid);

    return wrapper;
}

/**
 * Conecta el botón «Corregir» de cada tarjeta con su formulario PATCH.
 */
function initAttendanceActions() {
    document.querySelectorAll('[data-correct-attendance]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = button.closest('article')?.querySelector('[data-correct-form]');
            if (!form) return;

            const content = buildCorrectionContent(button.dataset.currentCode ?? '');
            const name = button.dataset.studentName || 'este bailarín';

            openModal({
                type: 'warning',
                title: 'Corregir asistencia',
                message: `Nuevo estado para ${name}. La corrección actualiza la marca del día y recalcula el saldo.`,
                content,
                actions: [
                    { label: 'Cancelar', className: 'btn-secondary', onClick: closeModal },
                    {
                        label: 'Guardar corrección',
                        name: 'confirm',
                        className: 'btn-primary disabled:cursor-not-allowed disabled:opacity-50',
                        disabled: true,
                        onClick: () => {
                            const selected = content.querySelector('input[name="attendance_type_code"]:checked');
                            if (!selected) return;

                            form.querySelector('[data-correct-type]').value = selected.value;
                            closeModal();
                            form.submit();
                        },
                    },
                ],
                onMount: ({ actions }) => {
                    const confirm = actions.get('confirm');
                    if (!confirm) return;

                    content.querySelectorAll('input[name="attendance_type_code"]').forEach((radio) => {
                        radio.addEventListener('change', () => {
                            confirm.disabled = !content.querySelector('input[name="attendance_type_code"]:checked');
                        });
                    });

                    content.querySelector('input[name="attendance_type_code"]')?.focus();
                },
            });
        });
    });
}

export function initAttendance() {
    initModalDismiss();
    initAttendanceActions();

    const form = document.querySelector('[data-attendance-filters]');
    if (!form) return;

    const branchInput = form.querySelector('[data-filter-input="branch"]');
    const groupInput = form.querySelector('[data-filter-input="group"]');
    const searchInput = form.querySelector('[data-filter-input="search"]');
    const dateInput = form.querySelector('[data-filter-input="date"]');
    const clearButton = document.querySelector('[data-clear-attendance-filters]');
    const branchButtons = Array.from(document.querySelectorAll('[data-branch-filter]'));
    const groupButtons = Array.from(document.querySelectorAll('[data-group-filter]'));

    let searchTimer = null;

    const currentFilters = () => ({
        branch: (branchInput?.value ?? '').trim(),
        group: (groupInput?.value ?? '').trim(),
        search: (searchInput?.value ?? '').trim(),
    });

    /**
     * Refleja el estado del formulario en las pills/chips. `aria-pressed` es la
     * única fuente de verdad; los estilos activos son variantes de Tailwind.
     */
    const syncState = () => {
        const { branch, group, search } = currentFilters();

        branchButtons.forEach((button) => {
            const active = (button.dataset.branchFilter ?? '') === branch;
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        groupButtons.forEach((button) => {
            const active = (button.dataset.groupFilter ?? '') === group;
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (clearButton) {
            clearButton.hidden = branch === '' && group === '' && search === '';
        }
    };

    /**
     * Envía el formulario. La limpieza de filtros vacíos se hace en el evento
     * `formdata` para no deshabilitar campos (y no romper el estado al volver
     * con el botón Atrás del navegador).
     */
    const submit = () => {
        window.clearTimeout(searchTimer);
        searchTimer = null;

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    form.addEventListener('formdata', (event) => {
        ['branch_id', 'group_id', 'search', 'date'].forEach((name) => {
            const value = event.formData.get(name);

            if (typeof value === 'string' && value.trim() === '') {
                event.formData.delete(name);
            }
        });
    });

    branchButtons.forEach((button) => {
        button.addEventListener('click', () => {
            if (branchInput) branchInput.value = button.dataset.branchFilter ?? '';
            if (groupInput) groupInput.value = '';
            syncState();
            submit();
        });
    });

    groupButtons.forEach((button) => {
        button.addEventListener('click', () => {
            if (groupInput) groupInput.value = button.dataset.groupFilter ?? '';

            const branch = button.dataset.groupBranch ?? '';
            if (branch !== '' && branchInput) {
                branchInput.value = branch;
            }

            syncState();
            submit();
        });
    });

    const scheduleSearch = () => {
        syncState();
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(submit, SEARCH_DEBOUNCE_MS);
    };

    searchInput?.addEventListener('input', scheduleSearch);
    searchInput?.addEventListener('search', scheduleSearch);

    dateInput?.addEventListener('change', () => {
        syncState();
        submit();
    });

    clearButton?.addEventListener('click', () => {
        if (branchInput) branchInput.value = '';
        if (groupInput) groupInput.value = '';
        if (searchInput) searchInput.value = '';
        syncState();
        submit();
    });

    form.addEventListener('submit', () => {
        window.clearTimeout(searchTimer);
        searchTimer = null;
    });

    syncState();
}
