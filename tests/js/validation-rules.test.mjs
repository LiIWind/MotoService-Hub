import test from 'node:test';
import assert from 'node:assert/strict';
import { validateFields } from '../../public/js/validation-rules.js';

const login = { email: 'ala@example.org', password: 'a' };
const registration = {
    ...login, name: 'Łucja Żółć', phone: '+48 (12) 345-67.89',
    password: '🙂'.repeat(8), password_repeat: '🙂'.repeat(8),
};
const car = { plate: 'kr 123', make: 'Fiat', model: '500', productionYear: '1900', mileage: '0001' };
const booking = { carId: '0001', serviceId: '9007199254740993', day: '2028-02-29', time: '00:00', termsAccepted: '1' };

for (const [kind, fields] of Object.entries({ login, register: registration, car, booking })) {
    test(kind + ' – poprawne dane i brak wymaganych pól', () => {
        assert.deepEqual(validateFields(kind, fields), {});
        assert.deepEqual(Object.keys(validateFields(kind, {})).sort(), Object.keys(fields).sort());
    });
}

function check(kind, name, valid, invalid) {
    test(kind + ' – ' + name, () => {
        for (const value of valid) {
            assert.equal(validateFields(kind, { [name]: value })[name], undefined);
        }
        for (const value of invalid) {
            assert.ok(validateFields(kind, { [name]: value })[name]);
        }
    });
}

for (const kind of ['login', 'register']) {
    check(kind, 'email', [' \t' + 'a'.repeat(250) + '@x.pl\r\n'], ['', 'abc', 'a'.repeat(251) + '@x.pl']);
    check(kind, 'password', ['ą'.repeat(36)], ['', 'ą'.repeat(37), '12345678\0']);
}
check('login', 'password', [' ', 'x'], ['']);
check('register', 'password', ['🙂'.repeat(8)], ['🙂'.repeat(7)]);
check('register', 'name', [' ' + 'Ł'.repeat(120)], ['  ', '\u00a0', 'a\u200b', 'a'.repeat(121)]);
check('register', 'phone', ['1'.repeat(20)], ['+()', '1+2', '١', '1'.repeat(21)]);
test('Powtórzenie zachowuje końcowe spacje', () => {
    assert.ok(validateFields('register', { ...registration, password_repeat: registration.password + ' ' }).password_repeat);
});

check('car', 'plate', ['A'.repeat(12)], ['ß', 'KR\t1', 'A'.repeat(13)]);
for (const name of ['make', 'model']) {
    check('car', name, [' ' + '🚗'.repeat(60)], [' ', 'a\0', 'a'.repeat(61)]);
}
check('car', 'productionYear', ['1900', '2100'], ['1899', '2101', '0001', '2e3']);
check('car', 'mileage', ['0', '2147483647'], ['1e3', '-1', '2147483648', ' 1']);
for (const name of ['serviceId', 'carId']) {
    check('booking', name, ['9223372036854775807'], ['0', '-1', '1e3', '9223372036854775808', 1]);
}
check('booking', 'day', ['2000-02-29'], ['1900-02-29', '2028-02-30', '2028-2-01', '2028-13-01']);
check('booking', 'time', ['23:00'], ['', '09:30', '24:00', '9:00']);
check('booking', 'termsAccepted', ['1'], ['on', 1, '0']);
const issue = '🚗'.repeat(498) + '\r\n\r';
check('booking', 'description', ['', issue], [issue + 'a', '\0']);
