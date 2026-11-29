/**
 * Formulario de alta/edición de bailarines.
 * Sin promoción, la tarifa se toma de la sucursal del grupo elegido.
 * Los selects usan un desplegable interno para no desbordar el viewport móvil.
 */

let selectSeq = 0;

/**
 * Registro compartido de desplegables para no añadir un listener global por
 * cada <select> de la página.
 */
const controllers = [];
let globalListenersBound = false;

function bindGlobalListeners() {
    if (globalListenersBound) return;
    globalListenersBound = true;

    const repositionOpenMenus = () => {
        controllers.forEach((controller) => controller.reposition());
    };

    window.addEventListener('scroll', repositionOpenMenus, { passive: true });
    window.addEventListener('resize', repositionOpenMenus, { passive: true });

    document.addEventListener('pointerdown', (event) => {
        controllers.forEach((controller) => {
            if (controller.isOpen() && !controller.parent.contains(event.target)) {
                controller.close();
            }
        });
    });
}

export function enhanceSelect(select) {
    const parent = select.parentElement;
    if (!parent || parent.querySelector('.select-menu')) return;

    const id = select.id || `student-select-${++selectSeq}`;
    const menu = document.createElement('div');
    menu.className = 'select-menu';
    menu.id = `${id}-menu`;
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-hidden', 'true');

    const overlay = document.createElement('button');
    overlay.type = 'button';
    overlay.className = 'select-overlay';
    overlay.tabIndex = -1;
    overlay.setAttribute('aria-hidden', 'true');

    select.setAttribute('aria-haspopup', 'listbox');
    select.setAttribute('aria-controls', menu.id);
    select.setAttribute('aria-expanded', 'false');
    parent.append(overlay, menu);

    let options = [];
    let activeIndex = -1;

    const setActive = (index) => {
        if (!options.length) return;

        activeIndex = (index + options.length) % options.length;
        const rows = menu.querySelectorAll('.select-option');
        rows.forEach((row, i) => row.classList.toggle('is-active', i === activeIndex));
        select.setAttribute('aria-activedescendant', rows[activeIndex]?.id ?? '');
    };

    const close = () => {
        menu.setAttribute('aria-hidden', 'true');
        select.setAttribute('aria-expanded', 'false');
        select.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    };

    const choose = (index) => {
        const option = options[index];
        if (!option) return;

        select.value = option.value;
        close();
        select.dispatchEvent(new Event('change', { bubbles: true }));
        select.focus();
    };

    const buildMenu = () => {
        options = Array.from(select.options);
        menu.replaceChildren();

        options.forEach((option, index) => {
            const row = document.createElement('button');
            row.type = 'button';
            row.className = 'select-option';
            row.id = `${menu.id}-option-${index}`;
            row.setAttribute('role', 'option');
            row.setAttribute('aria-selected', option.selected ? 'true' : 'false');
            row.textContent = option.textContent.trim();
            row.addEventListener('click', () => choose(index));
            row.addEventListener('pointerenter', () => setActive(index));
            menu.append(row);
        });
    };

    /**
     * Ancla el desplegable al campo pero usando coordenadas del viewport, de
     * modo que nunca se salga de la pantalla (ni a los lados ni por arriba o
     * abajo), que es el problema típico en móvil.
     */
    const positionMenu = () => {
        const rect = select.getBoundingClientRect();
        const margin = 8;
        const gap = 6;
        const viewportWidth = window.innerWidth;
        const viewportHeight = window.innerHeight;

        const width = Math.min(rect.width, viewportWidth - margin * 2);
        const left = Math.min(Math.max(rect.left, margin), viewportWidth - margin - width);

        // Altura estimada según el número de opciones, acotada a la pantalla.
        const desiredHeight = Math.min(320, options.length * 44 + 8);
        const spaceBelow = viewportHeight - rect.bottom - gap - margin;
        const spaceAbove = rect.top - gap - margin;
        const openBelow = spaceBelow >= Math.min(desiredHeight, 200) || spaceBelow >= spaceAbove;
        const availableHeight = Math.max(0, openBelow ? spaceBelow : spaceAbove);
        const maxHeight = Math.max(0, Math.min(desiredHeight, availableHeight));

        menu.style.position = 'fixed';
        menu.style.left = `${left}px`;
        menu.style.right = 'auto';
        menu.style.width = `${width}px`;
        menu.style.maxHeight = `${maxHeight}px`;

        if (openBelow) {
            menu.dataset.placement = 'bottom';
            menu.style.top = `${rect.bottom + gap}px`;
            menu.style.bottom = 'auto';
        } else {
            menu.dataset.placement = 'top';
            menu.style.top = 'auto';
            menu.style.bottom = `${viewportHeight - rect.top + gap}px`;
        }
    };

    const open = () => {
        buildMenu();
        menu.setAttribute('aria-hidden', 'false');
        select.setAttribute('aria-expanded', 'true');

        const selected = options.findIndex((option) => option.selected);
        setActive(selected >= 0 ? selected : 0);
        positionMenu();
    };

    const isOpen = () => menu.getAttribute('aria-hidden') === 'false';

    // Mantiene el desplegable pegado al campo (y dentro de la pantalla) si el
    // usuario desplaza o cambia el tamaño del viewport con el menú abierto.
    const reposition = () => {
        if (isOpen()) positionMenu();
    };

    controllers.push({ parent, isOpen, close, reposition });
    bindGlobalListeners();

    overlay.addEventListener('click', (event) => {
        event.preventDefault();
        if (isOpen()) {
            close();
            return;
        }
        select.focus();
        open();
    });

    select.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen()) {
            event.preventDefault();
            close();
            return;
        }
        if (event.key === 'Tab' && isOpen()) {
            close();
            return;
        }
        if (!['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) return;

        event.preventDefault();
        if (!isOpen()) {
            open();
        } else if (event.key === 'ArrowDown') {
            setActive(activeIndex + 1);
        } else if (event.key === 'ArrowUp') {
            setActive(activeIndex - 1);
        } else {
            choose(activeIndex);
        }
    });
}

export function initStudentForm() {
    const form = document.querySelector('[data-student-form]');
    const group = document.getElementById('group_id');
    const fee = document.getElementById('fee');
    const promo = document.getElementById('is_promo');

    if (form) {
        form.querySelectorAll('select').forEach(enhanceSelect);
    }

    const syncFee = () => {
        if (!fee || !group) return;

        const isPromo = promo?.checked ?? false;
        fee.readOnly = !isPromo;

        if (isPromo) return;

        const branchFee = group.selectedOptions[0]?.dataset.branchFee ?? '';
        if (branchFee !== '') {
            fee.value = branchFee;
        }
    };

    group?.addEventListener('change', syncFee);

    promo?.addEventListener('change', syncFee);

    syncFee();
}
