<?php
declare(strict_types=1);

// Ustawia motyw (data-theme na <html>) zanim przeglądarka wczyta CSS, więc strona nie miga jasnym motywem przed ciemnym.
// Dlatego skrypt jest w treści strony, stoi przed pierwszym arkuszem i nie ma defer. Zapisany wybór ma pierwszeństwo przed ustawieniem systemu;
// przełączanie obsługuje public/js/theme.js.
?>
<script>
    (function () {
        let savedTheme = null;

        try {
            savedTheme = localStorage.getItem('theme');
        } catch (error) {
            savedTheme = null;
        }

        const hasSavedTheme = savedTheme === 'light' || savedTheme === 'dark';
        const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

        document.documentElement.dataset.theme = hasSavedTheme
            ? savedTheme
            : (systemPrefersDark ? 'dark' : 'light');
    })();
</script>
<link rel="icon" type="image/svg+xml" href="/images/logo.svg">
