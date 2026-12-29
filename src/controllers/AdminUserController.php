<?php

declare(strict_types=1);

namespace App\Controller;

final class AdminUserController extends PanelController
{
    public function index(): void
    {
        $this->render('users', [
            'pageTitle' => 'Użytkownicy',
            'panelScreenTitle' => 'Użytkownicy',
            'activePanelLink' => 'users',
            ...$this->panelUserData(),
        ]);
    }
}
