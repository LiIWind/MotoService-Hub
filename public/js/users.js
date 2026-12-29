import { requestJson } from './api.js';

const list = document.querySelector('[data-users]');
const template = document.querySelector('[data-user-row]');
const refresh = document.querySelector('[data-refresh]');
const status = document.querySelector('.users [role="status"]');
const error = document.querySelector('.users [role="alert"]');
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const roles = { admin: 'Administrator', mechanic: 'Mechanik', client: 'Klient' };
let generation = 0;

function validUser(user) {
    return user && typeof user.id === 'string' && /^[1-9]\d*$/.test(user.id)
        && typeof user.name === 'string' && typeof user.email === 'string'
        && typeof user.role === 'string' && Object.hasOwn(roles, user.role)
        && typeof user.isBlocked === 'boolean' && typeof user.isSelf === 'boolean';
}

function renderUser(user) {
    const row = template.content.firstElementChild.cloneNode(true);
    row.dataset.id = user.id;
    row.querySelector('[data-name]').textContent = user.name;
    row.querySelector('[data-email]').textContent = user.email;
    row.querySelector('[data-role]').textContent = roles[user.role];
    const state = row.querySelector('[data-state]');
    state.textContent = user.isBlocked ? 'Zablokowane' : 'Aktywne';
    state.classList.add(user.isBlocked ? 'status--cancelled' : 'status--ready');

    if (user.isSelf) {
        row.querySelector('[data-actions]').textContent = 'Twoje konto';
        return row;
    }

    const block = row.querySelector('[data-action="block"]');
    const label = user.isBlocked ? 'Odblokuj' : 'Zablokuj';
    const icon = user.isBlocked ? 'unlock' : 'lock';
    block.dataset.blocked = String(user.isBlocked);
    block.querySelector('[data-label]').textContent = label;
    block.querySelector('use').setAttribute('href', '/images/icons.svg#' + icon);
    const account = user.name + ' (' + user.email + ')';
    block.setAttribute('aria-label', label + ' konto ' + account);
    row.querySelector('[data-action="delete"]').setAttribute('aria-label', 'Usuń konto ' + account);
    return row;
}

function renderUsers(users) {
    if (!Array.isArray(users) || !users.every(validUser)
        || new Set(users.map(user => user.id)).size !== users.length) {
        throw new Error('Nieprawidłowa lista kont.');
    }
    list.replaceChildren(...users.map(renderUser));
}

function showCount(message = '') {
    const count = list.childElementCount;
    const noun = { one: 'konto', few: 'konta', many: 'kont' }[new Intl.PluralRules('pl').select(count)];
    status.textContent = message + (count ? count + ' ' + noun : 'Brak kont do wyświetlenia.');
}

function setBusy(busy, disableActions = false) {
    refresh.disabled = busy;
    list.setAttribute('aria-busy', String(busy));
    for (const button of list.querySelectorAll('button')) {
        button.disabled = busy || disableActions;
    }
}

function accessLost(reason) {
    if (![401, 403].includes(reason.status)) return false;
    list.replaceChildren();
    status.textContent = '';
    error.textContent = reason.status === 401
        ? 'Sesja wygasła. Zaloguj się ponownie.'
        : 'Brak dostępu do kont. Otwórz stronę ponownie.';
    list.setAttribute('aria-busy', 'false');
    return true;
}

async function loadUsers(message = '') {
    const current = ++generation;
    setBusy(true);
    error.textContent = '';
    status.textContent = 'Pobieranie kont…';
    try {
        const { status: code, data } = await requestJson('/api/users');
        if (current !== generation) return;
        if (code !== 200) throw new Error();
        renderUsers(data);
        showCount(message);
        setBusy(false);
    } catch (reason) {
        if (current !== generation || accessLost(reason)) return;
        status.textContent = '';
        error.textContent = 'Nie udało się pobrać kont. Wybierz „Odśwież”, aby spróbować ponownie.';
        setBusy(false, true);
    }
}

async function changeUser(button) {
    const row = button.closest('[data-id]');
    const id = row.dataset.id;
    const remove = button.dataset.action === 'delete';
    if (remove) {
        const name = row.querySelector('[data-name]').textContent;
        const email = row.querySelector('[data-email]').textContent;
        if (!window.confirm(`Usunąć konto „${name}” (${email})? Tej operacji nie można cofnąć.`)) return;
    }

    const current = ++generation;
    setBusy(true);
    error.textContent = '';
    status.textContent = remove ? 'Usuwanie konta…' : 'Zapisywanie zmiany…';
    try {
        const path = '/api/users/' + id;
        const isBlocked = button.dataset.blocked === 'false';
        const { status: code, data } = remove
            ? await requestJson(path, { method: 'DELETE', csrfToken })
            : await requestJson(path + '/block', { method: 'PATCH', csrfToken, body: { isBlocked } });
        if (current !== generation) return;

        if (remove) {
            if (code !== 204) throw new Error();
            const next = row.nextElementSibling?.querySelector('button')
                ?? row.previousElementSibling?.querySelector('button') ?? refresh;
            row.remove();
            showCount('Usunięto konto. ');
            setBusy(false);
            next.focus();
        } else {
            if (code !== 200 || !validUser(data) || data.id !== id || data.isSelf
                || data.isBlocked !== isBlocked) throw new Error();
            const updated = renderUser(data);
            row.replaceWith(updated);
            showCount(isBlocked ? 'Zablokowano konto. ' : 'Odblokowano konto. ');
            setBusy(false);
            updated.querySelector('[data-action="block"]').focus();
        }
    } catch (reason) {
        if (current !== generation || accessLost(reason)) return;
        if (reason.status === 404) {
            await loadUsers('Konto już nie istnieje. ');
            refresh.focus();
            return;
        }
        showCount();
        const rejected = [400, 409, 415, 422].includes(reason.status);
        error.textContent = rejected ? reason.message
            : 'Nie udało się potwierdzić zmiany. Odśwież listę, aby sprawdzić stan konta.';
        setBusy(false, !rejected);
        (rejected ? button : refresh).focus();
    }
}

list.addEventListener('click', event => {
    const button = event.target.closest('button[data-action]');
    if (button && !button.disabled && !refresh.disabled) changeUser(button);
});
refresh.addEventListener('click', async () => {
    await loadUsers();
    refresh.focus();
});

// Historia przeglądarki nie może przywrócić listy ani odpowiedzi sprzed wylogowania.
window.addEventListener('pagehide', () => {
    generation++;
    list.replaceChildren();
    status.textContent = '';
    error.textContent = '';
    refresh.disabled = true;
});
window.addEventListener('pageshow', event => {
    if (event.persisted) loadUsers();
});

loadUsers();
