(() => {
    const dates = document.querySelectorAll('.booking-picker input[type=date]');
    const calendar = document.querySelector('#travel-calendar');
    if (!dates.length || !calendar?.showModal) return;

    for (const dialog of document.querySelectorAll('.booking-choice')) {
        dialog.querySelector('.booking-choice-close').addEventListener('click', () => dialog.close());
    }

    function activate(dialog, input, update, beforeOpen) {
        const field = input.closest('.booking-picker');
        const trigger = field.querySelector('.booking-picker-trigger');
        const sync = () => update(trigger.querySelector('strong'));
        sync();
        input.addEventListener('input', sync);
        input.addEventListener('change', sync);
        window.addEventListener('pageshow', sync);
        trigger.addEventListener('click', () => {
            sync();
            beforeOpen?.();
            dialog.showModal();
            dialog.addEventListener('close', () => {
                if (trigger.getClientRects().length) trigger.focus({preventScroll:true});
            }, {once:true});
        });
        field.classList.add('has-picker');
        trigger.hidden = false;
    }

    function choose(input, value, dialog) {
        input.value = value;
        input.dispatchEvent(new Event('input', {bubbles:true}));
        input.dispatchEvent(new Event('change', {bubbles:true}));
        dialog.close();
    }

    for (const [id,name] of [['departure-picker','airport'],['destination-picker','destination'],['pilgrim-picker','adults']]) {
        const dialog = document.getElementById(id);
        const select = document.querySelector('#search select[name="'+name+'"]');
        if (!dialog || !select) continue;
        const buttons = [...dialog.querySelectorAll('[data-value]')];
        activate(dialog, select, label => {
            label.textContent = select.selectedOptions[0]?.textContent || '';
            buttons.forEach(button => {
                button.setAttribute('aria-pressed', String(button.dataset.value === select.value));
            });
        });
        buttons.forEach(button => {
            button.addEventListener('click', () => choose(select, button.dataset.value, dialog));
        });
    }

    const withUTC = {timeZone:'UTC'};
    const dateLabel = new Intl.DateTimeFormat('en-GB', {...withUTC, day:'numeric', month:'short', year:'numeric'});
    const fullDate = new Intl.DateTimeFormat('en-GB', {...withUTC, dateStyle:'full'});
    const monthLabel = new Intl.DateTimeFormat('en-GB', {...withUTC, month:'long', year:'numeric'});
    const shortMonth = new Intl.DateTimeFormat('en-GB', {...withUTC, month:'short'});
    const parse = value => new Date(value + 'T00:00:00Z');
    const firstOfMonth = value => new Date(Date.UTC(value.getUTCFullYear(), value.getUTCMonth(), 1));
    const today = new Intl.DateTimeFormat('sv-SE', {timeZone:'Europe/London'}).format(new Date());
    const maxMonth = new Date(Date.UTC(9999,11,1));
    let date, earliest, minMonth, firstYear, month, nextYear;
    const days = calendar.querySelector('.calendar-days');
    const heading = calendar.querySelector('.calendar-month-label');
    const monthSelect = calendar.querySelector('#calendar-month-select');
    const yearSelect = calendar.querySelector('#calendar-year-select');
    const previous = calendar.querySelector('.calendar-previous');
    const next = calendar.querySelector('.calendar-next');
    const clear = calendar.querySelector('.calendar-clear');

    for (let index = 0; index < 12; index++) {
        monthSelect.add(new Option(shortMonth.format(new Date(Date.UTC(2000,index,1))), index));
    }

    function renderMonth(focusDate = '') {
        heading.textContent = 'Dates in ' + monthLabel.format(month);
        previous.disabled = month <= minMonth;
        next.disabled = month >= maxMonth;
        const year = month.getUTCFullYear();
        const index = month.getUTCMonth();
        const lastYear = Math.min(9999,year + 9);
        for (; nextYear <= lastYear; nextYear++) yearSelect.add(new Option(nextYear,nextYear));
        yearSelect.value = year;
        monthSelect.value = index;
        for (const option of monthSelect.options) {
            option.disabled = year === firstYear && Number(option.value) < minMonth.getUTCMonth();
        }
        const length = new Date(Date.UTC(year,index+1,0)).getUTCDate();
        const offset = (month.getUTCDay()+6)%7;
        const cells = document.createDocumentFragment();
        for (let day=1;day<=length;day++) {
            const current = new Date(Date.UTC(year,index,day));
            const iso = current.toISOString().slice(0,10);
            const cell = document.createElement('button');
            cell.type = 'button';
            cell.textContent = day;
            cell.dataset.date = iso;
            cell.disabled = current < earliest;
            cell.tabIndex = -1;
            cell.setAttribute('aria-label', fullDate.format(current));
            cell.setAttribute('aria-pressed', String(date.value === iso));
            if (iso === today) cell.setAttribute('aria-current','date');
            if (day===1) cell.style.gridColumnStart = offset+1;
            cells.append(cell);
        }
        days.replaceChildren(cells);
        const focusCell = (focusDate && days.querySelector('[data-date="'+focusDate+'"]:enabled'))
            || days.querySelector('[aria-pressed="true"]:enabled')
            || days.querySelector('button:enabled');
        if (focusCell) {
            focusCell.tabIndex = 0;
            if (focusDate) focusCell.focus();
        }
        clear.disabled = !date.value;
    }

    // One calendar serves every date field. Read the latest route constraints each time it opens.
    const title = calendar.querySelector('#travel-calendar-title');
    for (const input of dates) {
        if (input.closest('#search')) input.min = today;
        const flight = input.closest('.flight-date');
        const label = flight?.querySelector('label').textContent.trim();
        activate(calendar, input, strong => {
            strong.textContent = input.value ? dateLabel.format(parse(input.value)) : 'Select date';
            if (flight) strong.parentElement.setAttribute('aria-label', label + ': ' + strong.textContent);
        }, () => {
            date = input;
            title.textContent = label ? 'Choose a ' + label.replace(' *', '').toLowerCase() : 'Choose a travel date';
            earliest = parse(input.min > today ? input.min : today);
            minMonth = firstOfMonth(earliest);
            firstYear = nextYear = minMonth.getUTCFullYear();
            yearSelect.replaceChildren();
            const selected = input.value ? parse(input.value) : earliest;
            month = firstOfMonth(selected < earliest ? earliest : selected);
            renderMonth();
        });
    }

    function showMonth(year, index) {
        const target = new Date(Date.UTC(year,index,1));
        month = target < minMonth ? minMonth : target > maxMonth ? maxMonth : target;
        renderMonth();
    }
    const selectMonth = () => showMonth(Number(yearSelect.value),Number(monthSelect.value));
    monthSelect.addEventListener('change',selectMonth);
    yearSelect.addEventListener('change',selectMonth);
    previous.addEventListener('click', () => {
        showMonth(month.getUTCFullYear(),month.getUTCMonth()-1);
        if (previous.disabled) next.focus();
    });
    next.addEventListener('click', () => {
        showMonth(month.getUTCFullYear(),month.getUTCMonth()+1);
        if (next.disabled) previous.focus();
    });
    days.addEventListener('click', event => {
        const button = event.target.closest('button[data-date]');
        if (button && !button.disabled) choose(date, button.dataset.date, calendar);
    });
    days.addEventListener('keydown', event => {
        const offsets = {ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7};
        const offset = offsets[event.key];
        if (!offset || !event.target.dataset.date) return;
        event.preventDefault();
        const current = parse(event.target.dataset.date);
        current.setUTCDate(current.getUTCDate()+offset);
        if (current < earliest || firstOfMonth(current) > maxMonth) return;
        month = firstOfMonth(current);
        renderMonth(current.toISOString().slice(0,10));
    });
    clear.addEventListener('click', () => choose(date, '', calendar));
})();
