<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Account;
use App\Model\Identity;
use App\Repository\UserRepository;
use App\Transaction;

final class AccountService
{
    public function __construct(private readonly UserRepository $users, private readonly Transaction $transaction)
    {
    }

    /** @return list<Account> */
    public function accounts(Identity $actor): array
    {
        $this->requireAdmin($actor);

        return $this->users->findAccounts();
    }

    public function setBlocked(Identity $actor, int $id, bool $blocked): Account
    {
        return $this->transaction->run(function () use ($actor, $id, $blocked): Account {
            $account = $this->lockTarget($actor, $id);

            return $account->isBlocked() === $blocked ? $account : $this->users->setBlocked($id, $blocked);
        });
    }

    public function delete(Identity $actor, int $id): void
    {
        $this->transaction->run(function () use ($actor, $id): void {
            $this->lockTarget($actor, $id);
            if (!$this->users->deleteUnlinkedAccount($id)) {
                throw new ClientRequestException(409);
            }
        });
    }

    private function requireAdmin(Identity $actor): void
    {
        if (!AuthorizationService::canManageUsers($actor)) {
            throw new AccessDenied(403);
        }
    }

    private function lockTarget(Identity $actor, int $id): Account
    {
        $this->requireAdmin($actor);
        if ($actor->getId() === $id) {
            throw new ClientRequestException(422, ['id' => 'Nie możesz zmieniać własnego konta.']);
        }

        $accounts = $this->users->lockAccounts($actor->getId(), $id);
        $admin = $accounts[$actor->getId()] ?? null;
        if (!$admin || $admin->isBlocked() || $admin->getAuthVersion() !== $actor->getAuthVersion()) {
            throw new AccessDenied(401);
        }
        if ($admin->getRole() !== 'admin') {
            throw new AccessDenied(403);
        }

        return $accounts[$id] ?? throw new ClientRequestException(404);
    }
}
