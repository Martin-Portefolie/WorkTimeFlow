<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Timelog;
use App\Entity\Todo;
use App\Entity\User;
use App\Enum\TodoStatus;
use App\Service\TimelogWriter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class TimelogWriterTest extends TestCase
{
    public function testBacklogCannotReceiveTime(): void
    {
        $this->assertTimeRejected((new Todo())->setStatus(TodoStatus::BACKLOG), new User(), 'backlog_locked');
    }

    public function testColleagueCannotLogTimeAgainstClaimedWork(): void
    {
        $todo = new Todo();
        $todo->moveTo(TodoStatus::IN_PROGRESS, new User());
        $this->assertTimeRejected($todo, new User(), 'time_locked');
    }

    private function assertTimeRejected(Todo $todo, User $user, string $reason): void
    {
        $log = (new Timelog())->setTodo($todo)->setUser($user);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('wrapInTransaction')->willReturnCallback(static fn (callable $save) => $save());
        $entityManager->expects(self::never())->method('persist');
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('profile_workspace.'.$reason);
        (new TimelogWriter($entityManager, $translator))->save($log, 60, new \DateTime(), null);
    }
}
