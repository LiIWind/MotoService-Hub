const encoder = new TextEncoder();
const bytes = value => encoder.encode(value).length;
const characters = value => Array.from(value).length;
const trimAccount = value => value.replace(/^[ \t\r\n]+|[ \t\r\n]+$/g, '');

export const emailError = 'Podaj poprawny adres e-mail do 255 bajtów.';

function accountErrors({ name = '', email = '', phone = '', password = '', password_repeat = '' }, register) {
    const errors = {};
    email = trimAccount(email);
    if (!/^[^\s@]+@[^\s@]+$/.test(email) || bytes(email) > 255) {
        errors.email = emailError;
    }
    if (!password || password.includes('\0') || bytes(password) > 72) {
        errors.password = 'Podaj hasło do 72 bajtów bez znaku NUL.';
    } else if (register && characters(password) < 8) {
        errors.password = 'Hasło musi mieć co najmniej 8 znaków.';
    }
    if (!register) return errors;

    name = trimAccount(name);
    phone = trimAccount(phone);
    if (!/\S/u.test(name) || /\p{C}/u.test(name) || characters(name) > 120) {
        errors.name = 'Podaj imię i nazwisko (do 120 znaków).';
    }
    if (phone.length > 20 || !/\d/.test(phone) || !/^\+?[\d() .-]+$/.test(phone)) {
        errors.phone = 'Podaj numer telefonu do 20 znaków.';
    }
    if (!password_repeat || password_repeat !== password) {
        errors.password_repeat = 'Powtórz to samo hasło.';
    }
    return errors;
}

function inRange(value, min, max) {
    return /^\d+$/.test(value) && Number(value) >= min && Number(value) <= max;
}

function carErrors({ plate = '', make = '', model = '', productionYear, mileage }) {
    const errors = {};
    if (!/^[A-Za-z0-9]{1,12}$/.test(plate.replaceAll(' ', ''))) {
        errors.plate = 'Wpisz od 1 do 12 liter A–Z lub cyfr. Możesz użyć spacji.';
    }
    for (const [name, value, label] of [['make', make, 'markę'], ['model', model, 'model']]) {
        const trimmed = value.replace(/^[ \t\r\n\v]+|[ \t\r\n\v]+$/g, '');
        if (!trimmed || value.includes('\0') || characters(trimmed) > 60) {
            errors[name] = 'Podaj ' + label + ' (od 1 do 60 znaków).';
        }
    }
    if (!inRange(productionYear, 1900, 2100)) errors.productionYear = 'Wpisz rok od 1900 do 2100.';
    if (!inRange(mileage, 0, 2147483647)) errors.mileage = 'Wpisz pełne kilometry od 0 do 2 147 483 647.';
    return errors;
}

function positiveId(value) {
    if (typeof value !== 'string' || !/^\d+$/.test(value)) return false;
    const digits = value.replace(/^0+/, '');
    return digits.length > 0 && (digits.length < 19 || (digits.length === 19 && digits <= '9223372036854775807'));
}

function validDay(day) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(day) || day.startsWith('0000')) return false;
    const date = new Date(day);
    return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === day;
}

function bookingErrors({ serviceId, carId, day, time, termsAccepted, description = '' }) {
    const errors = {};
    if (!positiveId(serviceId)) errors.serviceId = 'Wybierz usługę.';
    if (!positiveId(carId)) errors.carId = 'Wybierz pojazd.';
    if (!validDay(day)) errors.day = 'Wybierz prawidłowy dzień wizyty.';
    if (!/^(?:[01]\d|2[0-3]):00$/.test(time)) errors.time = 'Wybierz pełną godzinę rozpoczęcia wizyty.';
    if (description.includes('\0')) {
        errors.description = 'Opis zawiera nieprawidłowe znaki.';
    } else if (characters(description.replace(/\r\n?/g, '\n')) > 500) {
        errors.description = 'Skróć opis do 500 znaków.';
    }
    if (termsAccepted !== '1') errors.termsAccepted = 'Zaakceptuj regulamin warsztatu.';
    return errors;
}

export function validateFields(kind, fields) {
    switch (kind) {
        case 'login':
        case 'register':
            return accountErrors(fields, kind === 'register');
        case 'car':
            return carErrors(fields);
        case 'booking':
            return bookingErrors(fields);
        default:
            throw new Error('Nieznany formularz.');
    }
}
