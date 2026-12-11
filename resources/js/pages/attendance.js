/**
 * Control de asistencia: prepara el estado del formulario de filtros.
 *
 * El filtrado, la búsqueda y la paginación se siguen resolviendo en backend;
 * este módulo solo arma la query del formulario y sincroniza el estado visual
 * de las pills y chips.
 */

const SEARCH_DEBOUNCE_MS = 400;

export function initAttendance() {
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
