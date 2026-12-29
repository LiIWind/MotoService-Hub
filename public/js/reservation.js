import { requestJson, ApiError } from './api.js';
import { onValidSubmit, showErrors } from './form-validation.js';

const bookingFields = ['serviceId', 'carId', 'day', 'time', 'description', 'termsAccepted'];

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

function confirmBooking(data, body) {
    const result = document.querySelector('[data-confirmation]');
    const heading = result.querySelector('h2');
    heading.textContent = 'Zarezerwowano wizytę ' + data.number;
    result.querySelector('[data-appointment]').textContent = body.day.split('-').reverse().join('.') + ' · ' + body.time;
    result.querySelector('[data-details]').href = '/reservation/' + data.orderId;
    result.hidden = false;
    heading.focus();
}

function mount(filter, booking, car) {
    const status = document.querySelector('[data-status]');
    const failure = document.querySelector('[data-load-error]');
    const retry = failure.querySelector('[data-retry]');
    const times = booking.querySelector('[data-times]');
    const issue = booking.elements.description;
    const submitError = booking.querySelector('[data-submit-error]');
    const carEntry = car.closest('details');
    const submitButton = booking.querySelector('button');
    const submitLabel = submitButton.textContent;
    let sequence = 0;
    let pending;
    let accessLost = false;
    let saving = false;
    let finished = false;

    function updateCount() {
        booking.querySelector('#issue-limit').textContent = Array.from(issue.value).length + ' / 500 znaków';
    }

    function lockPosts(locked) {
        car.querySelector('button').disabled = locked;
        times.disabled = locked || times.hidden;
        submitButton.disabled = times.disabled;
    }

    function report(error, conflict = '') {
        const link = failure.querySelector('a');
        accessLost = [401, 403].includes(error.status);
        retry.hidden = accessLost;
        link.href = error.status === 401 ? '/login' : '/reservation';
        link.textContent = error.status === 401 ? 'Zaloguj się' : 'Otwórz formularz ponownie';
        failure.querySelector('[role="alert"]').textContent = error instanceof ApiError
            ? error.message : 'Nie udało się odświeżyć terminów.';
        failure.hidden = false;
        status.textContent = conflict;
    }

    async function refresh(conflict = '') {
        if (accessLost || saving || finished) return;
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
        submitError.hidden = true;
        status.textContent = conflict || 'Pobieranie terminów…';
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
            const notice = !data.days.length ? 'Brak harmonogramu pracy. Spróbuj ponownie później.'
                : data.times.length ? 'Terminy zostały odświeżone.' : 'Brak wolnych godzin. Wybierz inny dzień.';
            status.textContent = [conflict, notice].filter(Boolean).join(' ');
        } catch (error) {
            if (current === sequence) report(error, conflict);
        } finally {
            if (current === sequence) {
                pending = null;
                booking.setAttribute('aria-busy', 'false');
            }
        }
    }

    function setSaving(active) {
        saving = active;
        booking.setAttribute('aria-busy', String(active));
        submitButton.textContent = active ? 'Zapisywanie wizyty…' : submitLabel;
        filter.inert = carEntry.inert = booking.inert = active || finished;
        lockPosts(active || finished || accessLost || !!pending);
    }

    function refuse(error) {
        if (error.status === 422) {
            const fields = Object.fromEntries(bookingFields
                .filter(name => text(error.errors[name]))
                .map(name => [name, error.errors[name]]));
            submitError.textContent = error.message;
            submitError.hidden = false;
            showErrors(booking, fields);
        } else if (error.status === 409) {
            times.querySelectorAll('input').forEach(input => { input.checked = false; });
            refresh(error.errors.time || 'Termin jest już zajęty. Wybierz inną godzinę.');
        } else {
            report(error);
            retry.hidden = true;
            if (error.status === 404) failure.querySelector('a').textContent = 'Wybierz nowy termin';
            failure.querySelector('a').focus();
        }
    }

    async function save(fields) {
        if (pending || saving || finished || accessLost || times.hidden || submitButton.disabled) return;
        const body = Object.fromEntries(bookingFields.map(name => [name, fields.get(name)]));
        const selection = new FormData(filter);
        if (['serviceId', 'carId', 'day'].some(name => selection.get(name) !== body[name])) {
            refresh();
            return;
        }

        const csrfToken = fields.get('csrfToken');
        submitError.hidden = true;
        failure.hidden = true;
        status.textContent = 'Zapisywanie wizyty…';
        setSaving(true);
        let refusal;
        try {
            const result = await requestJson('/api/reservation', { method: 'POST', body, csrfToken });
            const { orderId, number } = result.data ?? {};
            if (result.status !== 201 || !text(orderId) || !/^[1-9]\d*$/.test(orderId)
                || number !== 'MS-' + orderId) {
                throw new Error('Nieprawidłowe potwierdzenie.');
            }
            finished = true;
            filter.hidden = carEntry.hidden = booking.hidden = true;
            document.querySelector('[data-time-hint]')?.remove();
            confirmBooking(result.data, body);
        } catch (error) {
            if (error instanceof ApiError && [401, 403, 404, 409, 422].includes(error.status)) {
                refusal = error;
                finished = [401, 403, 404].includes(error.status);
            } else {
                // Serwer mógł zapisać wizytę przed utratą odpowiedzi.
                finished = true;
                const notice = document.querySelector('[data-uncertain]');
                notice.hidden = false;
                notice.focus();
            }
        } finally {
            status.textContent = '';
            setSaving(false);
        }
        if (refusal) refuse(refusal);
    }

    filter.querySelector('[data-filter-hint]').textContent = 'Terminy odświeżają się po zmianie wyboru.';
    filter.querySelector('button').textContent = 'Odśwież terminy';
    issue.addEventListener('input', updateCount);
    booking.addEventListener('input', () => { submitError.hidden = true; });
    updateCount();
    filter.addEventListener('change', event => {
        if (event.target.matches('#service, #vehicle, [name="day"]')) refresh();
    });
    filter.addEventListener('submit', event => {
        event.preventDefault();
        refresh();
    });
    retry.addEventListener('click', () => refresh());
    car.addEventListener('submit', event => {
        if (car.querySelector('button').disabled) event.preventDefault();
    }, true);
    onValidSubmit(booking, save);
}

const booking = document.querySelector('[data-booking]');
if (booking) {
    mount(document.querySelector('[data-reservation-filter]'), booking, document.querySelector('[data-car-form]'));
}
