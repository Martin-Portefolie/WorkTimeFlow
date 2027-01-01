<?php

namespace App\Repository;

use App\Entity\Todo;
use App\Entity\Project;
use App\Entity\User;
use App\Enum\TodoStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Todo>
 */
class TodoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Todo::class);
    }

    /** @return Todo[] */
    public function findForTerminalList(?string $search = null, ?Project $project = null, int $limit = 50): array
    {
        $queryBuilder = $this->createQueryBuilder('todo')
            ->leftJoin('todo.project', 'project')->addSelect('project')
            ->orderBy('todo.name', 'ASC')
            ->addOrderBy('todo.id', 'ASC')
            ->setMaxResults($limit);

        if ($search !== null && $search !== '') {
            $condition = 'LOWER(todo.name) LIKE :searchTerm OR LOWER(project.name) LIKE :searchTerm';
            if (ctype_digit($search)) {
                $condition = 'todo.id = :id OR ' . $condition;
                $queryBuilder->setParameter('id', (int) $search);
            }
            $queryBuilder->andWhere($condition)->setParameter('searchTerm', '%' . mb_strtolower($search) . '%');
        }
        if ($project) {
            $queryBuilder->andWhere('todo.project = :project')->setParameter('project', $project);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function findAccessibleById(User $user, int $id): ?Todo
    {
        return $this->accessibleQuery($user)
            ->andWhere('todo.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return Todo[] */
    public function findAccessibleToUser(User $user): array
    {
        return $this->accessibleQuery($user)->getQuery()->getResult();
    }

    public function findForTimeRegistration(User $user): array
    {
        return $this->accessibleQuery($user)
            ->andWhere('todo.status != :backlog')
            ->setParameter('backlog', TodoStatus::BACKLOG->value)
            ->getQuery()->getResult();
    }

    /** @return Todo[] */
    public function findActiveForUser(User $user): array
    {
        return $this->accessibleQuery($user)
            ->addSelect('project')
            ->andWhere('todo.assignee = :user')
            ->andWhere('todo.status IN (:active)')
            ->setParameter('active', array_column(TodoStatus::ACTIVE, 'value'))
            ->orderBy('todo.id', 'ASC')
            ->getQuery()->getResult();
    }

    public function hasRecordedTime(Todo $todo): bool
    {
        return null !== $this->createQueryBuilder('todo')
            ->select('todo.id')
            ->join('todo.timelogs', 'timelog')
            ->where('todo = :todo')->setParameter('todo', $todo)
            ->andWhere('timelog.totalMinutes != 0')
            ->setMaxResults(1)
            ->getQuery()->getOneOrNullResult();
    }

    private function accessibleQuery(User $user): \Doctrine\ORM\QueryBuilder
    {
        return $this->createQueryBuilder('todo')
            ->leftJoin('todo.assignee', 'assignee')->addSelect('assignee')
            ->join('todo.project', 'project')
            ->join('project.teams', 'team')
            ->where(':user MEMBER OF team.users')
            ->setParameter('user', $user)
            ->distinct();
    }

    /**
     * Get todos for projects where the user is assigned to a team.
     */
    public function findTodosByUserProjects(User $user, array $projects): array
    {
        return $this->createQueryBuilder('todo')
            ->leftJoin('todo.timelogs', 'timelog')
            ->select('todo, COALESCE(SUM(timelog.totalMinutes), 0) AS totalMinutesLogged')
            ->where('todo.project IN (:projects)')
            ->setParameter('projects', $projects)
            ->groupBy('todo.id')
            ->getQuery()
            ->getResult(\Doctrine\ORM\Query::HYDRATE_OBJECT);
    }
}
