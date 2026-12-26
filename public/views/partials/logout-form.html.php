<?php

declare(strict_types=1);

?>
<form class="logout" method="post" action="/logout">
    <input type="hidden" name="csrfToken" value="<?= htmlspecialchars($logoutToken, ENT_QUOTES, 'UTF-8') ?>">
    <button class="logout__button" type="submit">Wyloguj się</button>
</form>
