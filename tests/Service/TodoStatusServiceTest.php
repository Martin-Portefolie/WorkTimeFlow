<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Todo;
use App\Entity\User;
use App\Enum\TodoStatus;
use App\Repository\TodoRepository;
use App\Service\Profile\TodoStatusService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TodoStatusServiceTest extends TestCase
{
    public static function statusValues(): iterable
    {
        yield 'legacy form' => ['in_progress', TodoStatus::IN_PROGRESS];
        yield 'claim' => ['in progress', TodoStatus::IN_PROGRESS];
        yield 'return to backlog' => ['backlog', TodoStatus::BACKLOG];
    }

    #[DataProvider('statusValues')]
    public function testSavesAccessibleTodo(string $value, TodoStatus $expected): void
    {
        $user = new User();
        $todo = new Todo();
        $todos = $this->createMock(TodoRepository::class);
        $todos->expects(self::once())->method('findAccessibleById')->with($user, 42)->willReturn($todo);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('wrapInTransaction')
            ->willReturnCallback(static fn (callable $change) => $change());
        $entityManager->expects(self::once())->method('refresh')->with($todo, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);

        $service = new TodoStatusService($todos, $entityManager);
        self::assertSame($todo, $service->change($user, 42, $value));
        self::assertSame($expected, $todo->getStatus());
    }

    public function testMemberCanTakeSeveralTodosBeforeLoggingTime(): void
    {
        $member = new User();
        $incoming = (new Todo())->setStatus(TodoStatus::BACKLOG);
        $pending = new Todo();
        self::assertSame(['in progress'], $incoming->availableMoves($member));
        $incoming->moveTo(TodoStatus::IN_PROGRESS, $member);
        $pending->moveTo(TodoStatus::IN_PROGRESS, $member);

        self::assertSame($member, $incoming->getAssignee());
        self::assertSame($member, $pending->getAssignee());
        self::assertSame(TodoStatus::PREPARING, $incoming->getStatus());
        self::assertCount(0, $incoming->getTimelogs());
        self::assertCount(0, $pending->getTimelogs());
        $incoming->moveTo(TodoStatus::PENDING, $member);
        self::assertNull($incoming->getAssignee());
        self::assertSame($member, $pending->getAssignee());
    }

    public function testReviewerClaimsWorkBeforeCompletion(): void
    {
        $developer = new User();
        $reviewer = new User();
        $todo = new Todo();
        $todo->moveTo(TodoStatus::IN_PROGRESS, $developer);
        $todo->moveTo(TodoStatus::REVIEW, $developer);
        $todo->moveTo(TodoStatus::IN_PROGRESS, $reviewer);

        self::assertSame(TodoStatus::REVIEWING, $todo->getStatus());
        self::assertSame('team', $todo->boardColumn($developer));
        self::assertSame('in progress', $todo->boardColumn($reviewer));
        self::assertSame([], $todo->availableMoves($developer));
        $todo->moveTo(TodoStatus::COMPLETED, $reviewer);
        self::assertSame(TodoStatus::COMPLETED, $todo->getStatus());
    }

    public static function shortcuts(): iterable
    {
        yield 'skip development' => [TodoStatus::PENDING, TodoStatus::REVIEW];
        yield 'skip both claims' => [TodoStatus::PENDING, TodoStatus::COMPLETED];
        yield 'skip review' => [TodoStatus::IN_PROGRESS, TodoStatus::COMPLETED];
        yield 'skip reviewer claim' => [TodoStatus::REVIEW, TodoStatus::COMPLETED];
        yield 'forge review phase' => [TodoStatus::PENDING, TodoStatus::REVIEWING];
    }

    #[DataProvider('shortcuts')]
    public function testCannotSkipClaim(TodoStatus $from, TodoStatus $to): void
    {
        $user = new User();
        $todo = new Todo();
        if ($from === TodoStatus::IN_PROGRESS) {
            $todo->moveTo($from, $user);
        } else {
            $todo->setStatus($from);
        }

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('invalid_move');
        $todo->moveTo($to, $user);
    }

    public function testOwnerMustReleaseActiveWorkBeforeAnotherPersonCanTakeIt(): void
    {
        $owner = new User();
        $colleague = new User();
        $todo = new Todo();
        $todo->moveTo(TodoStatus::IN_PROGRESS, $owner);
        self::assertSame($owner, $todo->getAssignee());
        self::assertTrue($todo->isWorkedOnByAnother($colleague));
        self::assertSame('in progress', $todo->boardColumn($owner));
        self::assertSame('team', $todo->boardColumn($colleague));

        try {
            $todo->moveTo(TodoStatus::IN_PROGRESS, $colleague);
            self::fail('The second claim must be rejected.');
        } catch (\DomainException $exception) {
            self::assertSame('already_taken', $exception->getMessage());
        }

        self::assertSame($owner, $todo->getAssignee());
        $todo->moveTo(TodoStatus::PENDING, $owner);
        self::assertNull($todo->getAssignee());
        $todo->moveTo(TodoStatus::IN_PROGRESS, $colleague);
        self::assertSame($colleague, $todo->getAssignee());
        self::assertSame('team', $todo->boardColumn($owner));
        self::assertSame('in progress', $todo->boardColumn($colleague));
    }

    public function testCannotMoveLoggedWorkToBacklog(): void
    {
        $todo = new Todo();
        $todos = $this->createStub(TodoRepository::class);
        $todos->method('findAccessibleById')->willReturn($todo);
        $todos->method('hasRecordedTime')->willReturn(true);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('wrapInTransaction')->willReturnCallback(static fn (callable $change) => $change());

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('backlog_time');
        (new TodoStatusService($todos, $entityManager))->change(new User(), 42, 'backlog');
    }

    public function testNoWriteWithoutProjectAccess(): void
    {
        $todos = $this->createStub(TodoRepository::class);
        $todos->method('findAccessibleById')->willReturn(null);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('wrapInTransaction');

        $service = new TodoStatusService($todos, $entityManager);
        self::assertNull($service->change(new User(), 42, 'completed'));
    }

    public function testUnknownStatusIsRejectedBeforeWriting(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('wrapInTransaction');
        $service = new TodoStatusService($this->createStub(TodoRepository::class), $entityManager);
        $this->expectException(\InvalidArgumentException::class);
        $service->change(new User(), 42, 'unknown');
    }
}
