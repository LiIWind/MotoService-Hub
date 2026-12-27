<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <?php require __DIR__ . '/partials/theme-init.html.php'; ?>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/home.css">
    <script src="/js/theme.js" defer></script>
    <script src="/js/services.js" defer></script>
</head>
<body class="home-page">
    <!-- Arkusz zdjęć warsztatu z tekstem powitalnym w środkowej kolumnie (prototyp Web 01) -->
    <header class="hero">
        <?php foreach ($photoColumns as $column): ?>
            <div class="hero__column">
                <?php foreach ($column as $frame): ?>
                    <?php if ($frame === 'intro'): ?>
                        <div class="hero__intro">
                            <div class="hero__brand-row">
                                <p class="hero__brand">
                                    <img src="/images/logo.svg" alt="" width="36" height="36">
                                    MotoService Hub
                                </p>
                                <?php $themeTogglePlace = 'hero'; require __DIR__ . '/partials/theme-toggle.html.php'; ?>
                            </div>
                            <h1 class="hero__title">Serwis aut z rezerwacją online</h1>
                            <p class="hero__lead">Sprawdź wolne godziny, umów wizytę i śledź status naprawy na swoim koncie.</p>
                            <a class="button hero__action" href="<?= htmlspecialchars($reservationUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Panel warsztatu' : 'Zarezerwuj termin' ?></a>
                            <nav class="hero__nav" aria-label="Główna">
                                <ul>
                                    <li><a href="#uslugi">Usługi i ceny</a></li>
                                    <li><a href="#status">Status naprawy</a></li>
                                    <li><a href="#dojazd">Dojazd</a></li>
                                    <?php if ($logoutToken !== null): ?>
                                        <li><?php require __DIR__ . '/partials/logout-form.html.php'; ?></li>
                                    <?php else: ?>
                                        <li><a href="/login">Zaloguj się</a></li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        </div>
                    <?php else: ?>
                        <figure class="hero-photo hero-photo--<?= htmlspecialchars($frame['size'], ENT_QUOTES, 'UTF-8') ?>">
                            <img
                                class="hero-photo__image"
                                src="<?= htmlspecialchars($frame['src'], ENT_QUOTES, 'UTF-8') ?>"
                                alt=""
                                width="<?= (int) $frame['width'] ?>"
                                height="<?= (int) $frame['height'] ?>"
                            >
                            <figcaption class="hero-photo__caption hero-photo__caption--<?= htmlspecialchars($frame['tone'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($frame['caption'], ENT_QUOTES, 'UTF-8') ?></figcaption>
                        </figure>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </header>

    <main>
        <section class="slots" id="tablica" aria-labelledby="board-heading">
            <div class="slots__intro">
                <h2 class="home-title slots__title" id="board-heading">Tablica stanowisk</h2>
                <div class="slots__side">
                    <?php if ($boardDate === null): ?>
                        <p class="home-lead">Brak harmonogramu na najbliższe dni. Sprawdź dostępne usługi poniżej.</p>
                    <?php else: ?>
                        <p class="home-lead">
                            <?= htmlspecialchars($boardDate . ' · ' . $openingHours, ENT_QUOTES, 'UTF-8') ?><br>
                            Wolna godzina to propozycja. Po wyborze usługi i auta sprawdzimy, czy któreś stanowisko jest wolne przez cały czas wizyty.
                        </p>
                        <nav aria-label="Dzień tablicy">
                            <ul class="day-tabs">
                                <?php foreach ($tabs as $tab): ?>
                                    <li><a class="day-tabs__link" href="<?= htmlspecialchars($tab['url'], ENT_QUOTES, 'UTF-8') ?>"<?= $tab['current'] ? ' aria-current="date"' : '' ?>><?= htmlspecialchars($tab['label'], ENT_QUOTES, 'UTF-8') ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($boardDate !== null): ?>
                <div class="slots__scroll" role="region" aria-labelledby="board-heading" tabindex="0">
                    <table class="slots__table">
                        <caption class="visually-hidden">Wolne i zajęte godziny na stanowiskach <?= htmlspecialchars($boardDate, ENT_QUOTES, 'UTF-8') ?></caption>
                        <thead>
                            <tr>
                                <th class="slots__day" scope="col"><?= htmlspecialchars($boardDate, ENT_QUOTES, 'UTF-8') ?></th>
                                <?php foreach ($boardHours as $hour): ?>
                                    <th class="slots__hour" scope="col"><?= htmlspecialchars($hour, ENT_QUOTES, 'UTF-8') ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stations as $station): ?>
                                <tr class="slots__row">
                                    <th class="slots__station" scope="row"><?= htmlspecialchars($station['name'], ENT_QUOTES, 'UTF-8') ?> <small><?= htmlspecialchars($station['equipment'], ENT_QUOTES, 'UTF-8') ?></small></th>
                                    <?php foreach ($station['slots'] as $slot): ?>
                                        <?php $time = htmlspecialchars($slot['start'] . '–' . $slot['end'], ENT_QUOTES, 'UTF-8'); ?>
                                        <td class="slot slot--<?= htmlspecialchars($slot['status'], ENT_QUOTES, 'UTF-8') ?>"<?= $slot['hours'] > 1 ? ' colspan="' . (int) $slot['hours'] . '"' : '' ?>>
                                            <?php if ($slot['status'] === 'free'): ?>
                                                <a href="<?= htmlspecialchars($timeUrls[$slot['start']], ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= $time ?> wolne"><span class="slot__time"><?= htmlspecialchars($slot['start'], ENT_QUOTES, 'UTF-8') ?></span> wolne</a>
                                            <?php elseif ($slot['status'] === 'unavailable'): ?>
                                                <span class="slot__time"><?= $time ?></span> po czasie
                                            <?php else: ?>
                                                <span class="slot__time"><?= $time ?></span>
                                                zajęte <small><?= htmlspecialchars($slot['job'], ENT_QUOTES, 'UTF-8') ?></small>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <p class="slots__summary">Wolne godziny łącznie na wszystkich stanowiskach · <?= (int) $freeHours ?></p>
            <?php endif; ?>
        </section>

        <section class="process" aria-labelledby="process-heading">
            <h2 class="home-title process__title" id="process-heading">Jak umówić wizytę</h2>
            <p class="home-lead process__lead">
                Zaloguj się, wybierz auto i usługę, a potem sprawdź dostępne terminy.
            </p>
            <svg class="process__diagram" viewBox="0 0 1416 315" aria-hidden="true" focusable="false"><use href="/images/process-diagram.svg#process"></use></svg>
            <ol class="process__steps">
                <li class="process__step">
                    <h3 class="process__step-title">Wybierasz</h3>
                    <p class="process__step-text">Dodaj auto lub wybierz je z listy. Przy usłudze znajdziesz cenę i czas pracy.</p>
                </li>
                <li class="process__step">
                    <h3 class="process__step-title">Rezerwujesz</h3>
                    <p class="process__step-text">Wybierz godzinę i opisz problem. Przy zapisie ponownie sprawdzimy termin i przydzielimy stanowisko.</p>
                </li>
                <li class="process__step">
                    <h3 class="process__step-title">Sprawdzasz</h3>
                    <p class="process__step-text">Po zapisaniu rezerwacji zobaczysz szczegóły wizyty. Wrócisz do nich w zakładce Moje wizyty.</p>
                </li>
            </ol>
        </section>

        <section class="updates" aria-labelledby="updates-heading">
            <div class="updates__intro">
                <h2 class="updates__title" id="updates-heading">
                    <span class="updates__title-line">Wiesz, co się dzieje</span>
                    <span class="updates__title-line updates__title-line--end">z Twoim autem</span>
                </h2>
                <div class="updates__footer">
                    <p class="updates__lead">W zakładce Moje wizyty znajdziesz terminy i szczegóły napraw swoich aut.</p>
                    <a class="button button--outline updates__action" href="#status">Sprawdź status naprawy</a>
                </div>
            </div>
            <div class="updates__list">
                <article class="update">
                    <h3 class="update__title">Termin wizyty</h3>
                    <p class="update__text">Sprawdź, kiedy przywieźć auto i ile czasu przewidziano na usługę.</p>
                    <p class="update__tags">dzień, godzina, czas pracy</p>
                </article>
                <article class="update">
                    <h3 class="update__title">Dane auta</h3>
                    <p class="update__text">Jeśli masz kilka aut, numer rejestracyjny pomoże Ci znaleźć właściwą wizytę.</p>
                    <p class="update__tags">marka, model, rejestracja</p>
                </article>
                <article class="update">
                    <h3 class="update__title">Status naprawy</h3>
                    <p class="update__text">Otwórz szczegóły wizyty, żeby sprawdzić aktualny etap pracy.</p>
                    <p class="update__tags">status, usługa</p>
                </article>
                <article class="update">
                    <h3 class="update__title">Kosztorys</h3>
                    <p class="update__text">Gdy warsztat przygotuje kosztorys, w szczegółach wizyty zobaczysz pozycje i ich łączną wartość.</p>
                    <p class="update__tags">pozycje, kwoty, suma</p>
                </article>
            </div>
        </section>

        <section class="services" id="uslugi" aria-labelledby="services-heading">
            <h2 class="services__title" id="services-heading">Usługi i ceny</h2>
            <?php if ($serviceCards === []): ?>
                <p class="home-lead">Obecnie nie ma wyróżnionych usług.</p>
            <?php else: ?>
                <!-- Wspólny atrybut name pozwala rozłożyć tylko jedną kartę naraz. -->
                <div class="services__deck">
                    <?php foreach ($serviceCards as $index => $card): ?>
                        <details class="service" name="services"<?= $index === 0 ? ' open' : '' ?>>
                            <summary class="service__name"><?= htmlspecialchars($card['name'], ENT_QUOTES, 'UTF-8') ?></summary>
                            <div class="service__body">
                                <p class="service__text"><?= htmlspecialchars($card['description'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="service__details">
                                    <?= htmlspecialchars($card['details'], ENT_QUOTES, 'UTF-8') ?>
                                    <a class="service__link" href="<?= htmlspecialchars($card['url'], ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Tablica' : 'Zarezerwuj' ?></a>
                                </p>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="services__more"><?= htmlspecialchars($serviceCountLabel, ENT_QUOTES, 'UTF-8') ?> w cenniku <a href="<?= htmlspecialchars($reservationUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Panel warsztatu' : 'Wybierz usługę' ?></a></p>
        </section>

        <section class="faq" id="pytania" aria-labelledby="faq-heading">
            <h2 class="faq__title" id="faq-heading">Pytania przed wizytą</h2>
            <dl class="faq__list">
                <div class="faq__item">
                    <dt class="faq__question">Czy kliknięcie godziny rezerwuje termin?</dt>
                    <dd class="faq__answer">Godzina na tablicy to podpowiedź. Rezerwacja jest ważna dopiero po pomyślnym zapisie formularza.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Dlaczego w formularzu widzę mniej godzin?</dt>
                    <dd class="faq__answer">Usługa wymaga odpowiedniego sprzętu i wystarczająco długiej przerwy między wizytami. Sprawdzamy też, czy auto nie ma w tym czasie innej wizyty.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Czy mogę wybrać stanowisko?</dt>
                    <dd class="faq__answer">Warsztat przydziela dostępne stanowisko przy zapisie rezerwacji.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Jak umówić kolejne auto?</dt>
                    <dd class="faq__answer">W formularzu rezerwacji dodaj auto do konta, a potem wybierz dla niego usługę i termin.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Gdzie znajdę cenę?</dt>
                    <dd class="faq__answer">Cennik podaje ceny początkowe. Kosztorys przygotowany przez warsztat znajdziesz w szczegółach wizyty.</dd>
                </div>
            </dl>
        </section>

        <section class="status-check" id="status" aria-labelledby="status-heading">
            <div class="status-check__strip" aria-hidden="true">
                <?php foreach ($photoStrip as $photo): ?>
                    <img
                        class="status-check__photo status-check__photo--<?= htmlspecialchars($photo['shape'], ENT_QUOTES, 'UTF-8') ?>"
                        src="<?= htmlspecialchars($photo['src'], ENT_QUOTES, 'UTF-8') ?>"
                        alt=""
                        width="<?= (int) $photo['width'] ?>"
                        height="<?= (int) $photo['height'] ?>"
                        loading="lazy"
                    >
                <?php endforeach; ?>
            </div>
            <h2 class="status-check__title" id="status-heading">Sprawdź status naprawy</h2>
            <a class="status-check__link" href="<?= htmlspecialchars($statusUrl, ENT_QUOTES, 'UTF-8') ?>">
                <?= $staff ? 'Zlecenia warsztatu' : ($logoutToken === null ? 'Zaloguj się' : 'Moje wizyty') ?>
            </a>
            <div class="status-check__notes">
                <p>ul. Józefa Dietla 12, Kraków · 12 345 67 89</p>
            </div>
        </section>
    </main>

    <footer class="home-footer">
        <!-- Nazwa z bloków o różnej wysokości, jak słupki w znaku MotoService; ozdoba, bo nazwę czytnik ekranu ma już w nagłówku -->
        <p class="wordmark" aria-hidden="true"><span class="wordmark__block">M</span><span class="wordmark__block">O</span><span class="wordmark__block">T</span><span class="wordmark__block">O</span><span class="wordmark__block">S</span><span class="wordmark__block">E</span><span class="wordmark__block">R</span><span class="wordmark__block">V</span><span class="wordmark__block">I</span><span class="wordmark__block">C</span><span class="wordmark__block">E</span></p>
        <nav class="home-footer__nav" aria-label="Stopka">
            <section class="footer-links" aria-labelledby="footer-services">
                <h2 class="footer-links__title" id="footer-services">Usługi</h2>
                <ul class="footer-links__list">
                    <li><a href="#uslugi">Wymiana oleju</a></li>
                    <li><a href="#uslugi">Hamulce</a></li>
                    <li><a href="#uslugi">Diagnostyka</a></li>
                    <li><a href="#uslugi">Klimatyzacja</a></li>
                </ul>
            </section>
            <section class="footer-links" aria-labelledby="footer-reservation">
                <h2 class="footer-links__title" id="footer-reservation">Rezerwacja</h2>
                <ul class="footer-links__list">
                    <li><a href="#tablica">Tablica stanowisk</a></li>
                    <li><a href="<?= htmlspecialchars($reservationUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Panel warsztatu' : 'Nowa rezerwacja' ?></a></li>
                    <li><a href="<?= htmlspecialchars($statusUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Zlecenia' : 'Moje wizyty' ?></a></li>
                </ul>
            </section>
            <section class="footer-links" aria-labelledby="footer-workshop">
                <h2 class="footer-links__title" id="footer-workshop">Warsztat</h2>
                <ul class="footer-links__list">
                    <li><a href="#">Mechanicy</a></li>
                    <li><a href="#uslugi">Cennik</a></li>
                    <li><a href="#dojazd">Dojazd</a></li>
                </ul>
            </section>
            <section class="footer-links" aria-labelledby="footer-help">
                <h2 class="footer-links__title" id="footer-help">Pomoc</h2>
                <ul class="footer-links__list">
                    <li><a href="#pytania">Pytania</a></li>
                    <li><a href="#">Regulamin</a></li>
                    <li><a href="#">Prywatność</a></li>
                </ul>
            </section>
        </nav>
        <div class="home-footer__contact">
            <address id="dojazd">
                ul. Józefa Dietla 12, 31-070 Kraków<br>
                <a href="tel:+48123456789">12 345 67 89</a> ·
                <a href="mailto:warsztat@motoservice.pl">warsztat@motoservice.pl</a>
            </address>
            <p class="home-footer__hours"><a href="#tablica">Sprawdź godziny otwarcia</a></p>
        </div>
        <div class="home-footer__legal">
            <p>© 2026 MotoService Hub</p>
            <p>Zdjęcia: Shixart1985 (CC BY 2.0), Fortepan / Lissák Tivadar (CC BY-SA 3.0), Igor123121 (CC BY 4.0), via Wikimedia Commons</p>
        </div>
        <a class="button home-footer__action" href="<?= htmlspecialchars($reservationUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Panel warsztatu' : 'Zarezerwuj termin' ?></a>
    </footer>
</body>
</html>
