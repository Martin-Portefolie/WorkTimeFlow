<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Timelog;
use App\Entity\Todo;
use App\Entity\User;
use App\Repository\ProjectRepository;
use App\Repository\TimelogRepository;
use App\Repository\TodoRepository;
use App\Service\Profile\ProfileWorkspace;
use PHPUnit\Framework\TestCase;

final class ProfileWorkspaceTest extends TestCase
{
    public function testHistoricalWeekKeepsDailyTotalsAfterHandoffAcrossNewYear(): void
    {
        $user = new User();
        $date = new \DateTimeImmutable('2021-01-01');
        $todo = $this->createStub(Todo::class);
        $todo->method('getId')->willReturn(42);
        $todos = $this->createStub(TodoRepository::class);
        $todos->method('findActiveForUser')->willReturn([]);
        $timelogs = $this->createMock(TimelogRepository::class);
        $timelogs->expects(self::once())->method('findTimelogsByUserAndWeek')
            ->with($user, 53, 2020)->willReturn([
                (new Timelog())->setTodo($todo)->setDate($date)->setTotalMinutes(35),
                (new Timelog())->setTodo($todo)->setDate($date)->setTotalMinutes(40),
            ]);

        $workspace = new ProfileWorkspace($this->createStub(ProjectRepository::class), $todos, $timelogs);
        $week = $workspace->timeWeek($user, $date);

        self::assertSame(2020, $week['year']);
        self::assertSame(53, $week['week']);
        self::assertFalse($week['currentWeek']);
        self::assertSame('2020-12-25', $week['previousWeek']);
        self::assertSame('2021-01-08', $week['nextWeek']);
        self::assertSame('2020-12-28', array_key_first($week['days']));
        self::assertSame('2021-01-03', array_key_last($week['days']));
        self::assertFalse($week['timeRows'][42]['active']);
        self::assertSame(75, $week['timeRows'][42]['days']['2021-01-01']);
        self::assertSame(75, $week['weeklyMinutes']);
    }
}
