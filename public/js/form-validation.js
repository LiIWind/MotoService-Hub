import { validateFields, emailError } from './validation-rules.js';

const submitters = new WeakMap();

export function onValidSubmit(form, submit) {
    if (!submitters.has(form)) throw new Error('Formularz nie został zainicjalizowany.');
    submitters.set(form, submit);
}

export function validateForm(form) {
    const errors = validateFields(form.dataset.validate, Object.fromEntries(new FormData(form)));
    if (form.elements.namedItem('email')?.validity.typeMismatch) errors.email = emailError;
    return errors;
}

function controlsFor(form, name) {
    const filter = form.dataset.validate === 'booking' && ['serviceId', 'carId', 'day'].includes(name);
    const owner = filter ? document.querySelector('[data-reservation-filter]') : form;
    return Array.from(owner.elements).filter(field => field.name === name && field.type !== 'hidden');
}

function errorId(form, field) {
    if (form.dataset.validate === 'booking') return 'booking-error-' + field.name;
    if (form.dataset.validate === 'car') return 'error-' + field.name;
    return field.id + '-error';
}

function showField(form, name, message) {
    const controls = controlsFor(form, name);
    const first = controls[0];
    if (!first) return;

    const id = errorId(form, first);
    let error = document.getElementById(id);
    if (message) {
        if (!error) {
            error = document.createElement('p');
            error.className = 'field__error';
            error.id = id;
            const group = first.closest('fieldset, .field');
            if (group) group.append(error);
            else (first.closest('label') ?? first).after(error);
        }
        error.textContent = message;
        error.dataset.validationField = name;
    } else {
        error?.remove();
    }

    for (const control of controls) {
        const ids = new Set(control.getAttribute('aria-describedby')?.split(/\s+/));
        if (message) {
            ids.add(id);
            control.setAttribute('aria-invalid', 'true');
        } else {
            ids.delete(id);
            control.removeAttribute('aria-invalid');
        }
        if (ids.size) control.setAttribute('aria-describedby', [...ids].join(' '));
        else control.removeAttribute('aria-describedby');
    }
}

function messages(form) {
    const result = [...form.querySelectorAll('[data-validation-field]')];
    if (form.dataset.validate === 'booking') {
        result.unshift(...document.querySelectorAll('[data-reservation-filter] [data-validation-field]'));
    }
    return result;
}

function updateSummary(form, focus = false) {
    const errors = messages(form);
    const summary = form.querySelector('[data-validation-summary]');
    summary.hidden = !errors.length;
    if (focus && errors.length) {
        const controls = controlsFor(form, errors[0].dataset.validationField);
        (controls.find(field => field.checked) ?? controls[0]).focus();
    }
}

export function showErrors(form, errors) {
    for (const { dataset } of messages(form)) {
        if (!Object.hasOwn(errors, dataset.validationField)) showField(form, dataset.validationField, '');
    }
    for (const [name, message] of Object.entries(errors)) showField(form, name, message);
    updateSummary(form, true);
}

function prepareMessages(form) {
    if (!form.querySelector('[data-validation-summary]')) {
        const summary = document.createElement('p');
        summary.dataset.validationSummary = '';
        summary.className = ['login', 'register'].includes(form.dataset.validate) ? 'auth__error' : 'field__error';
        summary.setAttribute('role', 'alert');
        summary.textContent = 'Popraw zaznaczone pola i wyślij formularz ponownie.';
        summary.hidden = true;
        form.prepend(summary);
    }

    // PHP bez JS pokazuje błędy rezerwacji na wspólnej liście nad filtrem.
    if (form.dataset.validate === 'booking') {
        const list = document.querySelector('[data-booking-errors]');
        for (const item of list?.querySelectorAll('li') ?? []) {
            const name = item.id.slice('booking-error-'.length);
            if (!controlsFor(form, name).length) continue;
            item.remove();
            showField(form, name, item.textContent.trim());
        }
        if (list && !list.childElementCount) list.remove();
        updateSummary(form);
    } else {
        for (const field of form.querySelectorAll('[aria-invalid="true"]')) {
            document.getElementById(errorId(form, field)).dataset.validationField = field.name;
        }
    }
}

function mount(form) {
    prepareMessages(form);
    function checkField({ target }) {
        if (!target.name || target.type === 'hidden') return;
        const errors = validateForm(form);
        showField(form, target.name, errors[target.name]);
        const repeat = form.elements.namedItem('password_repeat');
        if (target.name === 'password' && repeat && (repeat.value || repeat.hasAttribute('aria-invalid'))) {
            showField(form, repeat.name, errors.password_repeat);
        }
        updateSummary(form);
    }

    form.addEventListener('focusout', event => {
        // Zmiana układu przed click może odsunąć przycisk spod kursora.
        if (event.relatedTarget?.type === 'submit' || event.target.hasAttribute('aria-invalid')) return;
        checkField(event);
    });
    form.addEventListener('input', checkField);
    form.addEventListener('change', event => {
        if (event.target.matches('input[type="radio"], input[type="checkbox"]')) checkField(event);
    });
    form.addEventListener('submit', event => {
        const submit = submitters.get(form);
        if (submit) {
            event.preventDefault();
            if (form.querySelector('button[type="submit"]').disabled) return;
        }
        const errors = validateForm(form);
        if (Object.keys(errors).length) {
            event.preventDefault();
            // Zachowaj komunikaty serwera dla pól, których użytkownik nie zmienił.
            for (const error of messages(form)) {
                errors[error.dataset.validationField] ??= error.textContent;
            }
            showErrors(form, errors);
        } else if (submit) {
            submit(new FormData(form));
        }
    });

    // Przeglądarka liczy jednostki UTF-16, a PHP liczy znaki Unicode.
    for (const field of form.querySelectorAll('[maxlength]')) field.removeAttribute('maxlength');
    submitters.set(form, null);
    form.noValidate = true;
}

document.querySelectorAll('form[data-validate]').forEach(mount);
