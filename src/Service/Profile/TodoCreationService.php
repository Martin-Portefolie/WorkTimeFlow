<?php

declare(strict_types=1);

namespace App\Service\Profile;

use App\Entity\Todo;
use App\Entity\User;
use App\Enum\TodoStatus;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TodoCreationService
{
    public function __construct(
        private ProjectRepository $projects,
        private EntityManagerInterface $entityManager,
    ) {}

    public function addToBacklog(User $user, int $projectId, Todo $todo): bool
    {
        // Membership can change after the user opens the project picker.
        $project = $this->projects->findAccessibleById($user, $projectId);
        if (!$project) {
            return false;
        }

        $todo->setProject($project)->setStatus(TodoStatus::BACKLOG);
        $this->entityManager->persist($todo);
        $this->entityManager->flush();

        return true;
    }
}
