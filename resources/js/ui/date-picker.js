/**
 * Selector de fecha con calendario propio.
 *
 * El `<input type="date">` sigue siendo la fuente de verdad y el respaldo sin
 * JS. Al mejorarlo, se vuelve de solo lectura y el popover nativo se reemplaza
 * por uno anclado al campo con `position: fixed`, de modo que nunca se sale
 * del viewport en móvil. Al elegir un día se actualiza el input y se dispara
 * `change`, por lo que los filtros existentes siguen funcionando igual.
 */

const MONTHS = [
    'enero',
    'febrero',
    'marzo',
    'abril',
    'mayo',
    'junio',
    'julio',
    'agosto',
    'septiembre',
    'octubre',
    'noviembre',
    'diciembre',
];

const WEEKDAYS = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

const controllers = [];
let globalListenersBound = false;

function pad(value) {
    return String(value).padStart(2, '0');
}

function partsToIso({ year, month, day }) {
    return `${year}-${pad(month + 1)}-${pad(day)}`;
}

function daysInMonth(year, month) {
    return new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
}

function parseIso(value) {
    if (typeof value !== 'string') return null;

    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    if (!match) return null;

    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);

    if (month < 0 || month > 11 || day < 1 || day > daysInMonth(year, month)) {
        return null;
    }

    return { year, month, day };
}

function localToday() {
    const now = new Date();

    return { year: now.getFullYear(), month: now.getMonth(), day: now.getDate() };
}

/**
 * Día de la semana con lunes = 0. Se calcula en UTC para que el resultado no
 * dependa de cambios de horario del navegador.
 */
function weekdayIndex(year, month, day) {
    return (new Date(Date.UTC(year, month, day)).getUTCDay() + 6) % 7;
}

function addDays({ year, month, day }, delta) {
    const date = new Date(Date.UTC(year, month, day + delta));

    return {
        year: date.getUTCFullYear(),
        month: date.getUTCMonth(),
        day: date.getUTCDate(),
    };
}

function isAfter(parts, max) {
    if (!max) return false;

    if (parts.year !== max.year) return parts.year > max.year;
    if (parts.month !== max.month) return parts.month > max.month;

    return parts.day > max.day;
}

function sameDay(a, b) {
    return a && b && a.year === b.year && a.month === b.month && a.day === b.day;
}

function capitalize(value) {
    return value.charAt(0).toUpperCase() + value.slice(1);
}

function bindGlobalListeners() {
    if (globalListenersBound) return;
    globalListenersBound = true;

    const repositionOpen = () => {
        controllers.forEach((controller) => controller.reposition());
    };

    window.addEventListener('scroll', repositionOpen, { passive: true });
    window.addEventListener('resize', repositionOpen, { passive: true });

    document.addEventListener('pointerdown', (event) => {
        controllers.forEach((controller) => {
            if (controller.isOpen() && !controller.contains(event.target)) {
                controller.close();
            }
        });
    });
}

function makeIconButton(icon, label, className) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = className;
    button.setAttribute('aria-label', label);

    const iconSpan = document.createElement('span');
    iconSpan.className = 'material-symbols-outlined icon-sm';
    iconSpan.setAttribute('aria-hidden', 'true');
    iconSpan.textContent = icon;

    button.append(iconSpan);

    return button;
}

function enhanceDatePicker(wrapper, input) {
    const today = parseIso(wrapper.dataset.datePickerToday) ?? localToday();
    let max = parseIso(input.max);
    let selected = parseIso(input.value) ?? today;
    let active = { ...selected };
    let viewYear = selected.year;
    let viewMonth = selected.month;
    let openFlag = false;

    const popoverId = `${input.id || 'date-picker'}-calendar`;

    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'date-picker-toggle';
    toggle.setAttribute('aria-label', 'Abrir calendario');
    toggle.setAttribute('aria-haspopup', 'dialog');
    toggle.setAttribute('aria-controls', popoverId);
    toggle.setAttribute('aria-expanded', 'false');

    const toggleIcon = document.createElement('span');
    toggleIcon.className = 'material-symbols-outlined icon-md';
    toggleIcon.setAttribute('aria-hidden', 'true');
    toggleIcon.textContent = 'expand_more';
    toggle.append(toggleIcon);

    const popover = document.createElement('div');
    popover.className = 'date-picker-popover';
    popover.id = popoverId;
    popover.hidden = true;
    popover.setAttribute('role', 'dialog');
    popover.setAttribute('aria-label', 'Seleccionar fecha');

    const header = document.createElement('div');
    header.className = 'date-picker-header';

    const prevButton = makeIconButton('chevron_left', 'Mes anterior', 'date-picker-nav');
    const title = document.createElement('div');
    title.className = 'date-picker-title';
    title.setAttribute('aria-live', 'polite');
    const nextButton = makeIconButton('chevron_right', 'Mes siguiente', 'date-picker-nav');

    header.append(prevButton, title, nextButton);

    const weekdays = document.createElement('div');
    weekdays.className = 'date-picker-weekdays';
    weekdays.setAttribute('aria-hidden', 'true');
    WEEKDAYS.forEach((weekday) => {
        const span = document.createElement('span');
        span.textContent = weekday;
        weekdays.append(span);
    });

    const grid = document.createElement('div');
    grid.className = 'date-picker-grid';
    grid.setAttribute('role', 'grid');
    grid.setAttribute('aria-label', 'Días del mes');

    const footer = document.createElement('div');
    footer.className = 'date-picker-footer';

    const todayButton = document.createElement('button');
    todayButton.type = 'button';
    todayButton.className = 'date-picker-today';
    todayButton.textContent = 'Hoy';
    footer.append(todayButton);

    popover.append(header, weekdays, grid, footer);

    input.readOnly = true;
    input.classList.add('date-picker-input-enhanced');
    input.setAttribute('aria-haspopup', 'dialog');
    input.setAttribute('aria-controls', popoverId);

    wrapper.append(toggle, popover);

    const isNextMonthAllowed = () => {
        if (!max) return true;

        const nextMonth = viewMonth === 11 ? 0 : viewMonth + 1;
        const nextYear = viewMonth === 11 ? viewYear + 1 : viewYear;

        return nextYear < max.year || (nextYear === max.year && nextMonth <= max.month);
    };

    const render = () => {
        title.textContent = `${capitalize(MONTHS[viewMonth])} ${viewYear}`;
        nextButton.disabled = !isNextMonthAllowed();

        grid.replaceChildren();

        const leading = weekdayIndex(viewYear, viewMonth, 1);
        const totalDays = daysInMonth(viewYear, viewMonth);

        for (let index = 0; index < leading; index++) {
            const blank = document.createElement('span');
            blank.className = 'date-picker-blank';
            blank.setAttribute('aria-hidden', 'true');
            grid.append(blank);
        }

        for (let day = 1; day <= totalDays; day++) {
            const parts = { year: viewYear, month: viewMonth, day };
            const isDisabled = isAfter(parts, max);
            const isSelected = sameDay(parts, selected);
            const isToday = sameDay(parts, today);

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'date-picker-day';
            button.textContent = String(day);
            button.disabled = isDisabled;
            button.setAttribute('aria-label', `${day} de ${MONTHS[viewMonth]} de ${viewYear}`);
            button.setAttribute('aria-selected', isSelected ? 'true' : 'false');
            button.tabIndex = active.day === day ? 0 : -1;

            if (isSelected) button.classList.add('is-selected');
            if (isToday) {
                button.classList.add('is-today');
                button.setAttribute('aria-current', 'date');
            }

            button.addEventListener('click', () => choose(parts));
            grid.append(button);
        }
    };

    const focusActive = () => {
        grid.querySelector('.date-picker-day[tabindex="0"]')?.focus({ preventScroll: true });
    };

    const position = () => {
        if (!openFlag) return;

        const rect = input.getBoundingClientRect();
        const margin = 8;
        const gap = 6;
        const viewportWidth = window.innerWidth;
        const viewportHeight = window.innerHeight;

        const width = Math.min(340, viewportWidth - margin * 2);
        const left = Math.min(Math.max(rect.left, margin), viewportWidth - margin - width);

        popover.style.width = `${width}px`;
        popover.style.left = `${left}px`;
        popover.style.maxHeight = '';

        const desiredHeight = popover.offsetHeight || 360;
        const spaceBelow = viewportHeight - rect.bottom - gap - margin;
        const spaceAbove = rect.top - gap - margin;
        const openBelow = spaceBelow >= Math.min(desiredHeight, 260) || spaceBelow >= spaceAbove;
        const available = Math.max(0, openBelow ? spaceBelow : spaceAbove);

        popover.style.maxHeight = `${Math.max(180, Math.min(available, 440))}px`;

        if (openBelow) {
            popover.dataset.placement = 'bottom';
            popover.style.top = `${rect.bottom + gap}px`;
            popover.style.bottom = 'auto';
        } else {
            popover.dataset.placement = 'top';
            popover.style.top = 'auto';
            popover.style.bottom = `${viewportHeight - rect.top + gap}px`;
        }
    };

    const close = () => {
        if (!openFlag) return;

        openFlag = false;
        popover.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-expanded', 'false');
    };

    const choose = (parts) => {
        if (isAfter(parts, max)) return;

        selected = { ...parts };
        input.value = partsToIso(parts);
        input.focus({ preventScroll: true });
        close();
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const moveActive = (delta) => {
        let next = addDays(active, delta);

        if (isAfter(next, max)) next = { ...max };

        active = next;
        viewYear = next.year;
        viewMonth = next.month;

        render();
        focusActive();
    };

    const moveMonth = (delta) => {
        if (delta > 0 && !isNextMonthAllowed()) return;

        let month = viewMonth + delta;
        let year = viewYear;

        if (month < 0) {
            month = 11;
            year -= 1;
        } else if (month > 11) {
            month = 0;
            year += 1;
        }

        viewYear = year;
        viewMonth = month;

        const day = Math.min(active.day, daysInMonth(viewYear, viewMonth));
        active = { year: viewYear, month: viewMonth, day };

        if (isAfter(active, max)) active = { ...max };

        render();
        focusActive();
    };

    const open = () => {
        controllers.forEach((controller) => {
            if (controller.close !== close && controller.isOpen()) controller.close();
        });

        max = parseIso(input.max);
        selected = parseIso(input.value) ?? today;

        if (isAfter(selected, max)) selected = { ...max };

        active = { ...selected };
        viewYear = selected.year;
        viewMonth = selected.month;

        openFlag = true;
        popover.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        input.setAttribute('aria-expanded', 'true');

        render();
        position();
        focusActive();
    };

    const controller = {
        isOpen: () => openFlag,
        close,
        reposition: position,
        contains: (target) => wrapper.contains(target) || popover.contains(target),
    };

    controllers.push(controller);
    bindGlobalListeners();

    input.addEventListener('click', (event) => {
        event.preventDefault();
        open();
    });

    input.addEventListener('keydown', (event) => {
        if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            open();
        } else if (event.key === 'Escape' && openFlag) {
            close();
        }
    });

    toggle.addEventListener('click', () => {
        if (openFlag) {
            close();
        } else {
            open();
        }
    });

    prevButton.addEventListener('click', () => moveMonth(-1));
    nextButton.addEventListener('click', () => moveMonth(1));
    todayButton.addEventListener('click', () => choose(today));

    popover.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            input.focus({ preventScroll: true });
        }
    });

    grid.addEventListener('keydown', (event) => {
        const deltas = {
            ArrowLeft: -1,
            ArrowRight: 1,
            ArrowUp: -7,
            ArrowDown: 7,
        };

        if (Object.prototype.hasOwnProperty.call(deltas, event.key)) {
            event.preventDefault();
            moveActive(deltas[event.key]);
            return;
        }

        if (event.key === 'PageUp' || event.key === 'PageDown') {
            event.preventDefault();
            moveMonth(event.key === 'PageUp' ? -1 : 1);
            return;
        }

        if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            const targetDay = event.key === 'Home' ? 1 : daysInMonth(viewYear, viewMonth);
            moveActive(targetDay - active.day);
        }
    });
}

/**
 * Mejora todos los selectores de fecha presentes en la página.
 */
export function initDatePickers() {
    document.querySelectorAll('[data-date-picker]').forEach((wrapper) => {
        if (wrapper.dataset.datePickerEnhanced === 'true') return;

        const input = wrapper.querySelector('input[type="date"]');
        if (!input) return;

        wrapper.dataset.datePickerEnhanced = 'true';
        enhanceDatePicker(wrapper, input);
    });
}
