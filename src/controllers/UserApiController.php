<?php

declare(strict_types=1);

namespace App\Controller;

use App\JsonRequest;
use App\JsonResponse;
use App\Model\Account;
use App\Model\Identity;
use App\Service\AccountService;
use App\Service\ClientRequestException;
use App\Service\SessionService;
use InvalidArgumentException;

final class UserApiController extends AppController
{
    public function __construct(
        private readonly Identity $admin,
        private readonly SessionService $session,
        private readonly AccountService $accounts,
    ) {
    }

    public function index(): void
    {
        $accounts = $this->accounts->accounts($this->admin);
        JsonResponse::send(200, ['data' => array_map($this->present(...), $accounts)]);
    }

    public function block(int $id): void
    {
        $this->session->verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        $raw = file_get_contents('php://input');
        try {
            $fields = JsonRequest::parse($_SERVER['CONTENT_TYPE'] ?? '', $raw === false ? '' : $raw);
        } catch (InvalidArgumentException $error) {
            JsonResponse::error($error->getCode());
            return;
        }

        if (array_keys($fields) !== ['isBlocked'] || !is_bool($fields['isBlocked'])) {
            JsonResponse::error(422, ['isBlocked' => 'Podaj wyłącznie stan blokady jako true lub false.']);
            return;
        }
        try {
            $account = $this->accounts->setBlocked($this->admin, $id, $fields['isBlocked']);
            JsonResponse::send(200, ['data' => $this->present($account)]);
        } catch (ClientRequestException $error) {
            JsonResponse::error($error->getCode(), $error->getErrors());
        }
    }

    public function delete(int $id): void
    {
        $this->session->verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        try {
            $this->accounts->delete($this->admin, $id);
            JsonResponse::noContent();
        } catch (ClientRequestException $error) {
            if ($error->getCode() === 409) {
                JsonResponse::send(409, [
                    'message' => 'Konto ma powiązania z warsztatem. Możesz je zablokować.',
                    'errors' => (object) [],
                ]);
                return;
            }
            JsonResponse::error($error->getCode(), $error->getErrors());
        }
    }

    private function present(Account $account): array
    {
        return [
            'id' => (string) $account->getId(),
            'name' => $account->getName(),
            'email' => $account->getEmail(),
            'role' => $account->getRole(),
            'isBlocked' => $account->isBlocked(),
            'isSelf' => $account->getId() === $this->admin->getId(),
        ];
    }
}
