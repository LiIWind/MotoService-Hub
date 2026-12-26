<?php

declare(strict_types=1);

namespace App\Controller;

final class ErrorController extends AppController
{
    public function notFound(): void
    {
        $this->renderNotFound();
    }

    public function denied(int $status): void
    {
        http_response_code($status);
        $this->render('denied', [
            'pageTitle' => $status === 401 ? 'Wymagane logowanie' : 'Brak dostępu',
            'status' => $status,
        ]);
    }

    public function unavailable(): void
    {
        http_response_code(503);
        $this->render('unavailable', [
            'pageTitle' => 'Strona chwilowo niedostępna',
        ]);
    }
}
