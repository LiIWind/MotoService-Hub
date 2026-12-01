// Przełączanie motywu jasny/ciemny. Motyw na starcie ustawia skrypt z partials/theme-init.html.php (przed CSS),
// ten plik obsługuje przyciski .theme-toggle i zmiany ustawienia systemu. Zapisany wybór ma pierwszeństwo przed systemem.

const STORAGE_KEY = 'theme';
const themeToggles = document.querySelectorAll('.theme-toggle');
const colorSchemeQuery = window.matchMedia('(prefers-color-scheme: dark)');

function getCurrentTheme() {
    return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
}

function getSavedTheme() {
    try {
        const theme = localStorage.getItem(STORAGE_KEY);
        return theme === 'light' || theme === 'dark' ? theme : null;
    } catch (error) {
        return null;
    }
}

function saveTheme(theme) {
    try {
        localStorage.setItem(STORAGE_KEY, theme);
    } catch (error) {
        // Bez dostępu do pamięci przeglądarki motyw działa tylko na bieżącej stronie.
    }
}

function getSystemTheme() {
    return colorSchemeQuery.matches ? 'dark' : 'light';
}

// Strona ma osobne paski dla telefonu i komputera, więc przełączników bywa kilka; wszystkie mówią to samo.
function syncThemeToggles() {
    const isDark = getCurrentTheme() === 'dark';

    themeToggles.forEach((toggle) => {
        toggle.setAttribute('aria-pressed', String(isDark));
        toggle.setAttribute('aria-label', isDark ? 'Włącz jasny motyw' : 'Włącz ciemny motyw');
    });
}

function setTheme(theme, remember = true) {
    document.documentElement.dataset.theme = theme;

    if (remember) {
        saveTheme(theme);
    }

    syncThemeToggles();
}

function applyPreferredTheme() {
    setTheme(getSavedTheme() ?? getSystemTheme(), false);
}

themeToggles.forEach((toggle) => {
    toggle.addEventListener('click', () => {
        setTheme(getCurrentTheme() === 'dark' ? 'light' : 'dark');
    });
});

// Zmiana motywu w systemie działa, dopóki użytkownik nie wybrał motywu sam (wtedy wygrywa zapis).
colorSchemeQuery.addEventListener('change', applyPreferredTheme);

// Strona przywrócona przyciskiem Wstecz (bfcache) albo otwarta w drugiej karcie mogła mieć inny motyw niż zapisany.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        applyPreferredTheme();
    }
});

window.addEventListener('storage', (event) => {
    if (event.key === STORAGE_KEY) {
        applyPreferredTheme();
    }
});

syncThemeToggles();
