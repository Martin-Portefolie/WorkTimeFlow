<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    /** @return Project[] */
    public function findForTerminalList(?string $searchTerm, int $limit, string $archivedFlag, ?\App\Entity\Client $client = null): array
    {
        $queryBuilder = $this->createQueryBuilder('project')
            ->leftJoin('project.client', 'client')->addSelect('client')
            ->leftJoin('project.teams', 'team')->addSelect('team')
            ->leftJoin('project.rate', 'rate')->addSelect('rate')
            ->orderBy('project.lastUpdated', 'DESC')
            ->setMaxResults($limit);

        if ($archivedFlag === 'active') {
            $queryBuilder->andWhere('project.isArchived = :archived')->setParameter('archived', false);
        }

        if ($archivedFlag === 'archived') {
            $queryBuilder->andWhere('project.isArchived = :archived')->setParameter('archived', true);
        }

        if ($searchTerm) {
            if (ctype_digit($searchTerm)) {
                $queryBuilder->andWhere('project.id = :id OR LOWER(project.name) LIKE :searchTerm OR LOWER(client.name) LIKE :searchTerm')
                    ->setParameter('id', (int) $searchTerm)
                    ->setParameter('searchTerm', '%' . mb_strtolower($searchTerm) . '%');
            } else {
                $queryBuilder->andWhere('LOWER(project.name) LIKE :searchTerm OR LOWER(client.name) LIKE :searchTerm')
                    ->setParameter('searchTerm', '%' . mb_strtolower($searchTerm) . '%');
            }
        }

        if ($client !== null) {
            $queryBuilder->andWhere('project.client = :client')->setParameter('client', $client);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * Current (non-archived) projects whose budget follows this rate.
     *
     * @return Project[]
     */
    public function findActiveByRate(\App\Entity\Rate $rate): array
    {
        return $this->createQueryBuilder('project')
            ->andWhere('project.rate = :rate')->setParameter('rate', $rate)
            ->andWhere('project.isArchived = :archived')->setParameter('archived', false)
            ->getQuery()
            ->getResult();
    }

    public function findAccessibleById(User $user, int $projectId): ?Project
    {
        return $this->createQueryBuilder('project')
            ->distinct()
            ->join('project.teams', 'team')
            ->where('project.id = :projectId')->setParameter('projectId', $projectId)
            ->andWhere(':user MEMBER OF team.users')->setParameter('user', $user)
            ->getQuery()->getOneOrNullResult();
    }

    /** Fetch the full team roster, scoped to the viewer's accessible projects. */
    public function boardMembers(array $projects): array
    {
        if (!$projects) {
            return [];
        }

        return $this->createQueryBuilder('project')
            ->select('project.id AS projectId, project.name AS projectName, team.id AS teamId, team.name AS teamName')
            ->addSelect('person.id AS userId, person.username AS username')
            ->join('project.teams', 'team')
            ->join('team.users', 'person')
            ->where('project IN (:projects)')->setParameter('projects', $projects)
            ->orderBy('project.id')->addOrderBy('team.name')->addOrderBy('team.id')
            ->addOrderBy('person.username')->addOrderBy('person.id')
            ->getQuery()->getArrayResult();
    }

    /** @return array<int, list<string>> Team names by project ID, limited to the user's memberships. */
    public function findTeamNamesByProjectForUser(User $user): array
    {
        $memberships = $this->createQueryBuilder('project')
            ->select('project.id AS projectId, team.name AS teamName')
            ->join('project.teams', 'team')
            ->where(':user MEMBER OF team.users')
            ->setParameter('user', $user)
            ->orderBy('team.name', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $teamNames = [];
        foreach ($memberships as $membership) {
            $teamNames[$membership['projectId']][] = $membership['teamName'];
        }

        return $teamNames;
    }

    /**
     * Get projects where the user is assigned to a team.
     */
    public function findProjectsByUser(User $user): array
    {
        return $this->createQueryBuilder('project')
            ->addSelect('client')
            ->join('project.client', 'client')
            ->join('project.teams', 'team')
            ->join('team.users', 'user') // Ensure the user is part of the team
            ->where('team IN (:teams)')
            ->andWhere('user = :user')
            ->setParameter('teams', $user->getTeams()->toArray()) // Convert collection to array
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }
}
