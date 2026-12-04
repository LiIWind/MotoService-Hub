<!-- Zdjęcie warsztatu przy formularzu logowania i rejestracji (na telefonie pas nad tytułem); widok ustawia $authPhoto przed dołączeniem -->
<figure class="auth-photo">
    <img
        class="auth-photo__image"
        src="<?= htmlspecialchars($authPhoto['src'], ENT_QUOTES, 'UTF-8') ?>"
        width="<?= (int) $authPhoto['width'] ?>"
        height="<?= (int) $authPhoto['height'] ?>"
        alt=""
    >
    <figcaption class="auth-photo__caption"><?= htmlspecialchars($authPhoto['caption'], ENT_QUOTES, 'UTF-8') ?></figcaption>
</figure>
