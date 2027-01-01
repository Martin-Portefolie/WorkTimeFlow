<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Project;
use App\Entity\Todo;
use App\Entity\User;
use App\Enum\TodoStatus;
use App\Repository\ProjectRepository;
use App\Service\Profile\TodoCreationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class TodoCreationServiceTest extends TestCase
{
    public function testNewTodoStartsUnassignedInTheSelectedProjectsBacklog(): void
    {
        $user = new User();
        $project = new Project();
        $todo = (new Todo())->setName('Prepare the first draft');
        $projects = $this->createMock(ProjectRepository::class);
        $projects->expects(self::once())->method('findAccessibleById')->with($user, 12)->willReturn($project);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with($todo);
        $entityManager->expects(self::once())->method('flush');

        $service = new TodoCreationService($projects, $entityManager);
        self::assertTrue($service->addToBacklog($user, 12, $todo));
        self::assertSame($project, $todo->getProject());
        self::assertSame(TodoStatus::BACKLOG, $todo->getStatus());
        self::assertNull($todo->getAssignee());
        self::assertCount(0, $todo->getTimelogs());
    }

    public function testNoWriteWhenProjectAccessHasBeenRevoked(): void
    {
        $user = new User();
        $projects = $this->createMock(ProjectRepository::class);
        $projects->expects(self::once())->method('findAccessibleById')->with($user, 42)->willReturn(null);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $service = new TodoCreationService($projects, $entityManager);
        self::assertFalse($service->addToBacklog($user, 42, new Todo()));
    }
}
