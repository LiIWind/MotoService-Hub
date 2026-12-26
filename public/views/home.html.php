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
                            <p class="hero__lead">Wybierz usługę i wolną godzinę, dodaj zdjęcie usterki, a postęp naprawy śledź tutaj.</p>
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
                <h2 class="home-title slots__title" id="board-heading">Tablica stanowisk, wtorek 3 listopada</h2>
                <div class="slots__side">
                    <p class="home-lead">
                        Cztery stanowiska, godziny od 7 do 18. Ciemne pola są zajęte, jasne są wolne.
                        Kliknij wolną godzinę, żeby zacząć rezerwację: zablokujemy ją dla Ciebie na 10 minut.
                    </p>
                    <nav aria-label="Dzień tablicy">
                        <ul class="day-tabs">
                            <li><a class="day-tabs__link" href="#tablica">Pn 2</a></li>
                            <li><a class="day-tabs__link" href="#tablica" aria-current="date">Wt 3</a></li>
                            <li><a class="day-tabs__link" href="#tablica">Śr 4</a></li>
                            <li><a class="day-tabs__link" href="#tablica">Cz 5</a></li>
                        </ul>
                    </nav>
                </div>
            </div>
            <div class="slots__scroll" role="region" aria-labelledby="board-heading" tabindex="0">
                <table class="slots__table">
                    <caption class="visually-hidden">Wolne i zajęte godziny na stanowiskach we wtorek 3 listopada</caption>
                    <thead>
                        <tr>
                            <th class="slots__day" scope="col">Wt, 3 listopada</th>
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
                                            <a href="<?= htmlspecialchars($reservationUrl, ENT_QUOTES, 'UTF-8') ?>"><span class="slot__time"><?= htmlspecialchars($slot['start'], ENT_QUOTES, 'UTF-8') ?></span> wolne</a>
                                        <?php elseif ($slot['status'] === 'selected'): ?>
                                            <strong><?= $time ?></strong> <small>wybrane przez Ciebie</small>
                                        <?php else: ?>
                                            <span class="slot__time"><?= $time ?></span>
                                            <?= htmlspecialchars($slot['plate'], ENT_QUOTES, 'UTF-8') ?> <small><?= htmlspecialchars($slot['job'], ENT_QUOTES, 'UTF-8') ?></small>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="slots__summary">Wolnych godzin we wtorek: <?= (int) $freeHours ?> · stanowisko 2, 9:00–11:00 czeka na Ciebie</p>
        </section>

        <section class="process" aria-labelledby="process-heading">
            <h2 class="home-title process__title" id="process-heading">Od opisu usterki do odbioru auta</h2>
            <p class="home-lead process__lead">
                Bez telefonów i karteczek: wszystko, co powiesz o aucie, trafia do jednego zlecenia
                przypiętego do jednej godziny na jednym stanowisku.
            </p>
            <svg class="process__diagram" viewBox="0 0 1416 315" aria-hidden="true" focusable="false"><use href="/images/process-diagram.svg#process"></use></svg>
            <ol class="process__steps">
                <li class="process__step">
                    <h3 class="process__step-title">Opisujesz</h3>
                    <p class="process__step-text">Usterka własnymi słowami i zdjęcie z telefonu. Mechanik zobaczy je przed wizytą.</p>
                </li>
                <li class="process__step">
                    <h3 class="process__step-title">Blokujemy</h3>
                    <p class="process__step-text">Godzina i stanowisko są Twoje od chwili wyboru. Nikt inny ich nie zarezerwuje.</p>
                </li>
                <li class="process__step">
                    <h3 class="process__step-title">Oddajemy</h3>
                    <p class="process__step-text">Gdy auto jest gotowe, dostajesz e-mail z kosztorysem i godziną odbioru.</p>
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
                    <p class="updates__lead">Każda zmiana przy podnośniku trafia do Ciebie od razu. Nie musisz dzwonić, żeby zapytać, czy już.</p>
                    <a class="button button--outline updates__action" href="#status">Sprawdź status naprawy</a>
                </div>
            </div>
            <div class="updates__list">
                <article class="update">
                    <h3 class="update__title">Potwierdzenie e-mailem</h3>
                    <p class="update__text">Zaraz po rezerwacji dostajesz e-mail z godziną, stanowiskiem i wstępnym kosztem.</p>
                    <p class="update__tags">termin, stanowisko, koszt</p>
                </article>
                <article class="update">
                    <h3 class="update__title">Przypomnienie dzień wcześniej</h3>
                    <p class="update__text">Dzień przed wizytą przypominamy o godzinie. Rezerwacja niepotwierdzona w 24 h wraca na tablicę.</p>
                    <p class="update__tags">e-mail, 24 h, zwolnienie godziny</p>
                </article>
                <article class="update">
                    <h3 class="update__title">Status na żywo</h3>
                    <p class="update__text">Mechanik zmienia status przy podnośniku, a Ty widzisz go od razu, bez odświeżania strony.</p>
                    <p class="update__tags">przyjęte, w trakcie, gotowe</p>
                </article>
                <article class="update">
                    <h3 class="update__title">Zgoda przed każdą dopłatą</h3>
                    <p class="update__text">Jeśli trzeba wymienić coś więcej, mechanik pyta Cię o zgodę i podaje cenę, zanim cokolwiek zrobi.</p>
                    <p class="update__tags">pytanie, cena, Twoja decyzja</p>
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
                        <details class="service" name="services"<?= $index === $openCard ? ' open' : '' ?>>
                            <summary class="service__name"><?= htmlspecialchars($card['service']->getName(), ENT_QUOTES, 'UTF-8') ?></summary>
                            <div class="service__body">
                                <p class="service__text"><?= htmlspecialchars($card['service']->getDescription(), ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="service__details">
                                    <?= htmlspecialchars($card['details'], ENT_QUOTES, 'UTF-8') ?>
                                    <a class="service__link" href="<?= htmlspecialchars($reservationUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Tablica' : 'Zarezerwuj' ?></a>
                                </p>
                            </div>
                        </details>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <p class="services__more"><?= htmlspecialchars($serviceCountLabel, ENT_QUOTES, 'UTF-8') ?> w cenniku <a href="#uslugi">Pełny cennik</a></p>
        </section>

        <section class="faq" id="pytania" aria-labelledby="faq-heading">
            <h2 class="faq__title" id="faq-heading">Pytania przed wizytą</h2>
            <dl class="faq__list">
                <div class="faq__item">
                    <dt class="faq__question">Co, jeśli nie potwierdzę rezerwacji?</dt>
                    <dd class="faq__answer">Po rezerwacji wysyłamy e-mail z linkiem. Jeśli nie klikniesz go w ciągu 24 godzin, rezerwacja wygasa, a godzina wraca na tablicę dla innych.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Jakie zdjęcia warto dodać?</dt>
                    <dd class="faq__answer">Miejsce usterki, kontrolkę na desce rozdzielczej albo dowód rejestracyjny. Wystarczą zdjęcia z telefonu: JPG, PNG lub WebP do 5 MB, najwyżej cztery.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Czy mogę zmienić godzinę?</dt>
                    <dd class="faq__answer">Tak, do 12 godzin przed wizytą, w zakładce Moje wizyty. Poprzednia godzina od razu wraca na tablicę.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Kiedy dowiem się, ile zapłacę?</dt>
                    <dd class="faq__answer">Wstępny koszt widzisz przy rezerwacji. Jeśli mechanik znajdzie coś więcej, zapyta o zgodę, zanim cokolwiek wymieni. Pełny kosztorys przychodzi e-mailem razem ze statusem Gotowe do odbioru.</dd>
                </div>
                <div class="faq__item">
                    <dt class="faq__question">Co, jeśli nie zdążę odebrać auta do 18:00?</dt>
                    <dd class="faq__answer">Auto zostaje na zamkniętym placu. Odbierzesz je następnego dnia od 7:00, bez dodatkowych opłat.</dd>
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
                <p>ul. Józefa Dietla 12, Kraków · Pn–Pt 7–18, Sob 8–14 · 12 345 67 89</p>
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
            <p class="home-footer__hours">Pn–Pt 7:00–18:00 · Sob 8:00–14:00</p>
        </div>
        <div class="home-footer__legal">
            <p>© 2026 MotoService Hub</p>
            <p>Zdjęcia: Shixart1985 (CC BY 2.0), Fortepan / Lissák Tivadar (CC BY-SA 3.0), Igor123121 (CC BY 4.0), via Wikimedia Commons</p>
        </div>
        <a class="button home-footer__action" href="<?= htmlspecialchars($reservationUrl, ENT_QUOTES, 'UTF-8') ?>"><?= $staff ? 'Panel warsztatu' : 'Zarezerwuj termin' ?></a>
    </footer>
</body>
</html>
