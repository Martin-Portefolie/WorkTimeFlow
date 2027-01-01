<?php

declare(strict_types=1);

namespace App\Service\Profile;

use App\Entity\User;
use App\Entity\Todo;
use App\Repository\ProjectRepository;
use App\Repository\TimelogRepository;
use App\Repository\TodoRepository;

final readonly class ProfileWorkspace
{
    public const COLUMNS = ['backlog', 'pending', 'in progress', 'team', 'review', 'completed'];

    public function __construct(
        private ProjectRepository $projects,
        private TodoRepository $todos,
        private TimelogRepository $timelogs,
    ) {}

    public function forUser(User $user): array
    {
        $projects = $this->projects->findProjectsByUser($user);
        $board = array_fill_keys(self::COLUMNS, []);
        $todos = $this->todos->findAccessibleToUser($user);
        foreach ($todos as $todo) {
            $board[$todo->boardColumn($user)][] = $todo;
        }

        return [
            'projects' => $projects,
            'teamRows' => $this->teamRows($projects),
            'teamNamesByProject' => $this->projects->findTeamNamesByProjectForUser($user),
            'board' => $board,
            'minutesByTodo' => $this->timelogs->minutesByTodo($user, $todos),
        ] + $this->timeWeek($user, activeTodos: $board['in progress']);
    }

    private function teamRows(array $projects): array
    {
        $rows = [];
        $primaryTeams = [];
        foreach ($this->projects->boardMembers($projects) as $member) {
            $projectId = $member['projectId'];
            $userId = $member['userId'];
            $rowKey = $projectId.'-'.$member['teamId'];
            $rows[$rowKey] ??= [
                'projectId' => $projectId, 'projectName' => $member['projectName'],
                'name' => $member['teamName'], 'members' => [],
            ];

            // A shared member has one set of cards per project, even across several teams.
            $member['alsoIn'] = $primaryTeams[$projectId][$userId] ?? null;
            $member['color'] = count($primaryTeams[$projectId] ?? []);
            $primaryTeams[$projectId][$userId] ??= $member['teamName'];
            $rows[$rowKey]['members'][] = $member;
        }

        return $rows;
    }

    public function states(User $user): array
    {
        $states = [];
        foreach ($this->todos->findAccessibleToUser($user) as $todo) {
            $states[] = self::cardState($todo, $user);
        }

        return $states;
    }

    public static function cardState(Todo $todo, User $user): array
    {
        return [
            'id' => $todo->getId(),
            'column' => $todo->boardColumn($user),
            'status' => $todo->getStatus()->value,
            'assignee' => $todo->getAssignee()?->getUsername(),
            'ownerId' => $todo->getAssignee()?->getId(),
            'mine' => $todo->getAssignee() === $user,
            'locked' => $todo->isWorkedOnByAnother($user),
            'destinations' => $todo->availableMoves($user),
        ];
    }

    // Reuse the board on first render. Later visits only need the user's active work.
    public function timeWeek(User $user, ?\DateTimeImmutable $date = null, ?array $activeTodos = null): array
    {
        $today = new \DateTimeImmutable('today', new \DateTimeZone($_ENV['APP_TIMEZONE'] ?? 'Europe/Copenhagen'));
        $selected = $date ?? $today;
        $week = (int) $selected->format('W');
        $year = (int) $selected->format('o');
        $monday = $selected->setISODate($year, $week);
        $days = [];
        for ($offset = 0; $offset < 7; ++$offset) {
            $days[$monday->modify("+$offset days")->format('Y-m-d')] = 0;
        }

        $rows = [];
        foreach ($activeTodos ?? $this->todos->findActiveForUser($user) as $todo) {
            $rows[$todo->getId()] = ['todo' => $todo, 'active' => true, 'days' => $days];
        }

        // Keep personal hours visible even after a handoff. Never include a teammate's time.
        $blankWeek = $days;
        foreach ($this->timelogs->findTimelogsByUserAndWeek($user, $week, $year) as $log) {
            $minutes = $log->getTotalMinutes();
            if (!$minutes) {
                continue;
            }
            $todo = $log->getTodo();
            $id = $todo->getId();
            $date = $log->getDate()->format('Y-m-d');
            $rows[$id] ??= ['todo' => $todo, 'active' => false, 'days' => $blankWeek];
            $rows[$id]['days'][$date] += $minutes;
            $days[$date] += $minutes;
        }

        return [
            'timeRows' => $rows, 'days' => $days, 'week' => $week, 'year' => $year,
            'selectedDate' => $selected->format('Y-m-d'),
            'previousWeek' => $selected->modify('-1 week')->format('Y-m-d'),
            'nextWeek' => $selected->modify('+1 week')->format('Y-m-d'),
            'currentWeek' => $selected->format('o-W') === $today->format('o-W'),
            'weeklyMinutes' => array_sum($days),
        ];
    }
}
