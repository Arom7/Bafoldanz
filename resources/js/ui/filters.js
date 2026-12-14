/**
 * Filtros compartidos de listados.
 *
 * Cada instancia se declara con `data-filter-root` y contiene un formulario
 * GET `data-filter-form`. El estado se envía al backend; este módulo solo
 * sincroniza las pills/chips y dispara el envío.
 *
 * Atributos:
 * - `data-filter-pill="branch|status"` + `data-filter-value`
 * - `data-group-filter` + `data-group-branch`
 * - `data-filter-input="branch|group|status|search|date"`
 * - `data-filter-auto-submit` en campos que envían al cambiar
 * - `data-filter-reset="keep"` en campos que Limpiar filtros debe conservar
 * - `data-filter-clear-target` con el id del formulario a limpiar
 */

const SEARCH_DEBOUNCE_MS = 400;

function initFilterInstance(root) {
    const form = root.querySelector('[data-filter-form]');
    if (!form) return;

    const field = (name) => form.querySelector(`[data-filter-input="${name}"]`);

    const branchInput = field('branch');
    const groupInput = field('group');
    const statusInput = field('status');
    const searchInput = field('search');

    const pills = Array.from(root.querySelectorAll('[data-filter-pill]'));
    const groupButtons = Array.from(root.querySelectorAll('[data-group-filter]'));
    const autoSubmitFields = Array.from(root.querySelectorAll('[data-filter-auto-submit]'));

    const clearButton = form.id
        ? document.querySelector(`[data-filter-clear-target="${form.id}"]`)
        : null;

    const clearableFields = Array.from(form.querySelectorAll('[data-filter-input]'))
        .filter((input) => input.dataset.filterReset !== 'keep');

    let searchTimer = null;

    const currentFilters = () => ({
        branch: (branchInput?.value ?? '').trim(),
        group: (groupInput?.value ?? '').trim(),
        status: (statusInput?.value ?? '').trim(),
        search: (searchInput?.value ?? '').trim(),
    });

    /**
     * Refleja el estado del formulario en las pills/chips. `aria-pressed` es la
     * única fuente de verdad; los estilos activos son variantes de Tailwind.
     */
    const syncState = () => {
        const filters = currentFilters();

        pills.forEach((pill) => {
            const kind = pill.dataset.filterPill ?? '';
            const value = pill.dataset.filterValue ?? '';
            const active = (filters[kind] ?? '') === value;

            pill.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        groupButtons.forEach((button) => {
            const active = (button.dataset.groupFilter ?? '') === filters.group;
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });

        if (clearButton) {
            clearButton.hidden = clearableFields.every((input) => input.value.trim() === '');
        }
    };

    /**
     * Envía el formulario. La limpieza de parámetros vacíos se hace en el
     * evento `formdata` para no deshabilitar campos (y no romper el estado al
     * volver con el botón Atrás del navegador).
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
        const emptyNames = [];

        for (const [name, value] of event.formData.entries()) {
            if (typeof value === 'string' && value.trim() === '') {
                emptyNames.push(name);
            }
        }

        emptyNames.forEach((name) => event.formData.delete(name));
    });

    pills.forEach((pill) => {
        pill.addEventListener('click', () => {
            const kind = pill.dataset.filterPill ?? '';
            const target = field(kind);

            if (!target) return;

            target.value = pill.dataset.filterValue ?? '';

            if (kind === 'branch' && groupInput) {
                groupInput.value = '';
            }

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

    autoSubmitFields.forEach((input) => {
        input.addEventListener('change', () => {
            syncState();
            submit();
        });
    });

    clearButton?.addEventListener('click', () => {
        clearableFields.forEach((input) => {
            input.value = '';
        });

        syncState();
        submit();
    });

    form.addEventListener('submit', () => {
        window.clearTimeout(searchTimer);
        searchTimer = null;
    });

    syncState();
}

/**
 * Inicializa todas las instancias de filtros presentes en la página.
 */
export function initFilters() {
    document.querySelectorAll('[data-filter-root]').forEach(initFilterInstance);
}
