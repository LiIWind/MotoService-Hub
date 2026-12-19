<?php
// Przełącznik motywu. Miejsce na stronie wybiera opcjonalna zmienna $themeTogglePlace ustawiana tuż przed dołączeniem
// (np. 'site-header', 'panel-appbar', 'visit-appbar'); daje modyfikator klasy theme-toggle--<miejsce>, a po użyciu jest usuwana,
// żeby nie przeszła do kolejnego dołączenia. Opis i aria-pressed aktualizuje public/js/theme.js.
?>
<button class="theme-toggle<?= isset($themeTogglePlace) ? ' theme-toggle--' . htmlspecialchars($themeTogglePlace, ENT_QUOTES, 'UTF-8') : '' ?>" type="button" aria-label="Włącz ciemny motyw" aria-pressed="false" title="Zmień motyw">
    <svg class="icon theme-toggle__moon" width="24" height="24" aria-hidden="true" focusable="false"><use href="/images/icons.svg#moon"></use></svg>
    <svg class="icon theme-toggle__sun" width="24" height="24" aria-hidden="true" focusable="false"><use href="/images/icons.svg#sun"></use></svg>
</button>
<?php unset($themeTogglePlace); ?>
