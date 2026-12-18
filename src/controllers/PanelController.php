<?php

declare(strict_types=1);

namespace App\Controller;

// Wspólna część kontrolerów panelu warsztatu: zalogowana osoba i nazwy statusów.
abstract class PanelController extends AppController
{
    // Przykładowe osoby z prototypu w Figmie, dopóki nie ma logowania.
    protected const MECHANIC = [
        'panelUserName' => 'Marek Nowak',
        'panelUserRole' => 'mechanik',
        'panelUserInitials' => 'MN',
        'panelUserKind' => 'mechanic',
    ];

    protected const ADMIN = [
        'panelUserName' => 'Eva Adamczyk',
        'panelUserRole' => 'administrator',
        'panelUserInitials' => 'EA',
        'panelUserKind' => 'admin',
    ];

    protected const STATUS_LABELS = [
        'in_progress' => 'W trakcie',
        'waiting' => 'Czeka na klienta',
        'ready' => 'Gotowe do odbioru',
        'planned' => 'Zaplanowane',
        'picked_up' => 'Odebrane',
        'cancelled' => 'Anulowana',
    ];
}
