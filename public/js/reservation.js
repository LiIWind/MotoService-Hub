import { requestJson, ApiError } from './api.js';
import { showErrors } from './form-validation.js';

const datePattern = /^\d{4}-\d{2}-\d{2}$/;
const timePattern = /^(?:[01]\d|2[0-3]):00$/;
const text = value => typeof value === 'string';

function matchesSelection(data, selection) {
    if (!data || data.serviceId !== selection.serviceId || data.carId !== selection.carId) return false;
    const { service, vehicleLabel, days, day, times } = data;
    if (!service || ![service.name, service.description, service.price, vehicleLabel].every(text)
        || !Number.isInteger(service.durationMinutes) || service.durationMinutes <= 0
        || !Array.isArray(days) || !Array.isArray(times)) return false;

    if (!days.length) return day === null && !times.length;
    return (!selection.day || selection.day === day)
        && days.every(item => item && text(item.date) && datePattern.test(item.date)
            && [item.label, item.weekday, item.countLabel].every(text))
        && days.some(item => item.date === day)
        && times.every(item => item && text(item.start) && text(item.end)
            && timePattern.test(item.start) && timePattern.test(item.end));
}

function choice(name, value, caption, selected, count) {
    const isDay = name === 'day';
    const label = document.createElement('label');
    label.className = isDay ? 'choice choice--day' : 'choice choice--slot';
    const input = document.createElement('input');
    input.type = 'radio';
    input.name = name;
    input.value = value;
    input.checked = selected;
    input.required = !isDay;
    const title = document.createElement(isDay ? 'time' : 'span');
    title.className = 'choice__value';
    title.textContent = caption;
    label.append(input, title);
    if (isDay) {
        title.dateTime = value;
        const hint = document.createElement('small');
        hint.className = 'choice__hint';
        hint.textContent = count;
        label.append(hint);
    }
    return label;
}

function renderSchedule(filter, booking, car, data) {
    const days = filter.querySelector('[data-days]');
    const times = booking.querySelector('[data-times]');
    const restoreFocus = days.contains(document.activeElement);
    const selected = data.days.find(item => item.date === data.day);
    const dayChoices = data.days.map(item => choice('day', item.date,
        item.weekday + ' ' + item.label, item.date === data.day, item.countLabel));
    const slots = data.times.map(item => choice('time', item.start, item.start + '–' + item.end, false));
    const timeLegend = times.querySelector('legend');
    timeLegend.textContent = 'Godziny wizyty · ' + (selected?.label ?? '');
    days.replaceChildren(days.querySelector('legend'), ...dayChoices);
    times.replaceChildren(timeLegend, ...slots);
    days.hidden = booking.hidden = !selected;
    times.hidden = !slots.length;
    booking.querySelector('[data-empty-times]').hidden = !!slots.length;

    const { service, serviceId, carId, day } = data;
    booking.querySelector('#term-heading').textContent = service.name + ' · ' + service.durationMinutes + ' min';
    booking.querySelector('[data-service-description]').textContent = service.description;
    booking.querySelector('[data-summary="service"]').textContent = service.name;
    booking.querySelector('[data-summary="vehicle"]').textContent = data.vehicleLabel;
    booking.querySelector('[data-summary="date"]').textContent = selected?.label ?? '';
    booking.querySelector('[data-summary="price"]').textContent = 'od ' + service.price;
    booking.elements.carId.value = carId;
    booking.elements.serviceId.value = car.elements.serviceId.value = serviceId;
    booking.elements.day.value = day ?? '';
    if (day) {
        if (!car.elements.day) {
            const field = document.createElement('input');
            field.type = 'hidden';
            field.name = 'day';
            car.append(field);
        }
        car.elements.day.value = day;
    } else {
        car.elements.day?.remove();
    }
    if (restoreFocus) (days.querySelector(':checked') ?? filter.querySelector('button')).focus();
}

function mount(filter, booking, car) {
    const status = document.querySelector('[data-status]');
    const failure = document.querySelector('[data-load-error]');
    const retry = failure.querySelector('[data-retry]');
    const times = booking.querySelector('[data-times]');
    const issue = booking.elements.description;
    let sequence = 0;
    let pending;
    let accessLost = false;

    function updateCount() {
        booking.querySelector('#issue-limit').textContent = Array.from(issue.value).length + ' / 500 znaków';
    }

    function lockPosts(locked) {
        car.querySelector('button').disabled = locked;
        times.disabled = locked || times.hidden;
        booking.querySelector('button').disabled = times.disabled;
    }

    function report(error) {
        const link = failure.querySelector('a');
        accessLost = [401, 403].includes(error.status);
        retry.hidden = accessLost;
        link.href = error.status === 401 ? '/login' : '/reservation';
        link.textContent = error.status === 401 ? 'Zaloguj się' : 'Otwórz formularz ponownie';
        failure.querySelector('[role="alert"]').textContent = error instanceof ApiError
            ? error.message : 'Nie udało się odświeżyć terminów.';
        failure.hidden = false;
        status.textContent = '';
    }

    async function refresh() {
        if (accessLost) return;
        const selection = {
            serviceId: filter.elements.serviceId.value,
            carId: filter.elements.carId.value,
        };
        const day = filter.querySelector('[name="day"]:checked');
        if (day) selection.day = day.value;
        const current = ++sequence;
        pending?.abort();
        pending = new AbortController();
        const { signal } = pending;
        lockPosts(true);
        booking.setAttribute('aria-busy', 'true');
        failure.hidden = true;
        status.textContent = 'Pobieranie terminów…';
        try {
            const path = '/api/reservation/availability?' + new URLSearchParams(selection);
            const { status: code, data } = await requestJson(path, { signal });
            if (current !== sequence) return;
            if (code !== 200 || !matchesSelection(data, selection)) {
                throw new ApiError(code, 'Nie udało się potwierdzić wybranych terminów.');
            }

            const changed = data.carId !== booking.elements.carId.value
                || data.serviceId !== booking.elements.serviceId.value;
            if (changed) {
                issue.value = '';
                booking.elements.termsAccepted.checked = false;
                filter.elements.retry?.remove();
                updateCount();
            }
            showErrors(booking, {});
            document.querySelector('[data-booking-errors]')?.remove();
            document.querySelector('[data-time-hint]')?.remove();
            renderSchedule(filter, booking, car, data);
            lockPosts(false);
            status.textContent = !data.days.length ? 'Brak harmonogramu pracy. Spróbuj ponownie później.'
                : data.times.length ? 'Terminy zostały odświeżone.' : 'Brak wolnych godzin. Wybierz inny dzień.';
        } catch (error) {
            if (current === sequence) report(error);
        } finally {
            if (current === sequence) {
                pending = null;
                booking.setAttribute('aria-busy', 'false');
            }
        }
    }

    filter.querySelector('[data-filter-hint]').textContent = 'Terminy odświeżają się po zmianie wyboru.';
    filter.querySelector('button').textContent = 'Odśwież terminy';
    issue.addEventListener('input', updateCount);
    updateCount();
    filter.addEventListener('change', event => {
        if (event.target.matches('#service, #vehicle, [name="day"]')) refresh();
    });
    filter.addEventListener('submit', event => {
        event.preventDefault();
        refresh();
    });
    retry.addEventListener('click', refresh);
    for (const form of [booking, car]) {
        form.addEventListener('submit', event => {
            if (form.querySelector('button').disabled) event.preventDefault();
        }, true);
    }
}

const booking = document.querySelector('[data-booking]');
if (booking) {
    mount(document.querySelector('[data-reservation-filter]'), booking, document.querySelector('[data-car-form]'));
}
