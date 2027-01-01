<?php

declare(strict_types=1);

namespace App\Service\Profile;

use App\Entity\User;
use App\Entity\Todo;
use App\Enum\TodoStatus;
use App\Repository\TodoRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TodoStatusService
{
    public function __construct(
        private TodoRepository $todos,
        private EntityManagerInterface $entityManager,
    ) {}

    public function change(User $user, int $id, string $value): ?Todo
    {
        // The original status form sends in_progress, the enum uses a space.
        $status = TodoStatus::tryFrom($value === 'in_progress' ? 'in progress' : $value);
        if (!$status) {
            throw new \InvalidArgumentException('Invalid Todo status');
        }

        $todo = $this->todos->findAccessibleById($user, $id);
        if (!$todo) {
            return null;
        }

        // Re-read under a write lock so two teammates cannot claim the same card.
        return $this->entityManager->wrapInTransaction(function () use ($todo, $status, $user): Todo {
            $this->entityManager->refresh($todo, LockMode::PESSIMISTIC_WRITE);
            if ($status === TodoStatus::BACKLOG && $this->todos->hasRecordedTime($todo)) {
                throw new \DomainException('backlog_time');
            }
            $todo->moveTo($status, $user);

            return $todo;
        });
    }
}
