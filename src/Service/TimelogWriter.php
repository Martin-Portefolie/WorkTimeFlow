<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Timelog;
use App\Enum\TodoStatus;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class TimelogWriter
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TranslatorInterface $translator,
    ) {}

    public function save(Timelog $log, int $minutes, \DateTimeInterface $date, ?string $description): void
    {
        $error = $this->entityManager->wrapInTransaction(function () use ($log, $minutes, $date, $description): ?string {
            // A teammate may have moved the Todo since the time form opened.
            $todo = $log->getTodo();
            if ($todo !== null) {
                $this->entityManager->refresh($todo, LockMode::PESSIMISTIC_WRITE);
                if ($todo->getStatus() === TodoStatus::BACKLOG) {
                    return 'profile_workspace.backlog_locked';
                }
                if ($todo->getAssignee() && $todo->getAssignee() !== $log->getUser()) {
                    return 'profile_workspace.time_locked';
                }
            }
            $log->setTotalMinutes($minutes)->setDate($date)->setDescription($description);
            $this->entityManager->persist($log);
            return null;
        });

        if ($error !== null) {
            throw new \InvalidArgumentException($this->translator->trans($error));
        }
    }
}
