<?php

namespace App\Service\Admin;

use App\Entity\Project;
use App\Entity\Rate;
use App\Enum\Priority;
use App\Repository\{ProjectRepository, ClientRepository, RateRepository, TeamRepository};
use App\Service\ProjectEstimateCalculator;
use Doctrine\ORM\EntityManagerInterface;

final class ProjectAdminService
{
    public function __construct(
        private readonly ProjectRepository $projects,
        private readonly ClientRepository $clients,
        private readonly RateRepository $rates,
        private readonly TeamRepository $teams,
        private readonly EntityManagerInterface $entityManager,
        private readonly ProjectEstimateCalculator $estimateCalculator,
    ) {}

    public function list(): array
    {
        return $this->projects->findBy([], ['id' => 'DESC'], 100);
    }

    public function choices(): array
    {
        return [
            'clients' => $this->clients->findBy([], ['name' => 'ASC']),
            'rates' => $this->rates->findBy([], ['name' => 'ASC']),
            'teams' => $this->teams->findBy([], ['name' => 'ASC']),
            'priorities' => Priority::cases(),
        ];
    }

    public function save(Project $project, array $data): void
    {
        $name = $this->validateName($data['name'] ?? null);
        $description = $this->text($data, 'description');
        if (mb_strlen($description) > 255) $this->invalid('description');
        $clientId = $this->text($data, 'client');
        $client = ctype_digit($clientId) ? $this->clients->find((int) $clientId) : null;
        if (!$client) $this->invalid('client');
        $deadline = $this->validateDeadline($data['deadline'] ?? null);
        $priority = $this->validatePriority($data);
        $rateId = $this->text($data, 'rate');
        $rate = $rateId !== '' && ctype_digit($rateId) ? $this->rates->find((int) $rateId) : null;
        if ($rateId !== '' && !$rate) $this->invalid('rate');
        $estimatedBudget = $this->validateEstimatedBudget($data);
        $estimatedMinutes = $this->validateEstimatedMinutes($data);
        $budgetIsEdited = $this->validateEstimateSource($data) === 'estimatedBudget';
        [$estimatedMinutes, $estimatedBudget] = $this->linkChangedEstimate($project, $estimatedMinutes, $estimatedBudget, $rate, $budgetIsEdited);
        $archived = $this->text($data, 'archived');
        $paid = $this->text($data, 'paid');
        if (!in_array($archived, ['0', '1'], true)) $this->invalid('archived');
        if (!in_array($paid, ['0', '1'], true)) $this->invalid('paid');
        $teamIds = $data['teams'] ?? [];
        if (!is_array($teamIds)) $this->invalid('teams');
        $teams = [];
        foreach ($teamIds as $id) {
            if (!is_string($id) || !ctype_digit($id)) $this->invalid('teams');
            $team = $this->teams->find((int) $id);
            if (!$team) $this->invalid('teams');
            $teams[$id] = $team;
        }

        // Validate all values and relations before mutating the managed entity.
        $project->setName($name)->setDescription($description === '' ? null : $description)
            ->setClient($client)->setDeadline($deadline)->setPriority($priority)->setRate($rate)
            ->setEstimatedBudget($estimatedBudget)
            ->setEstimatedTime($estimatedMinutes)
            ->setArchived($archived === '1')->setIsPaid($paid === '1');
        foreach ($project->getTeams()->toArray() as $team) {
            if (!in_array($team, $teams, true)) $project->removeTeam($team);
        }
        foreach ($teams as $team) $project->addTeam($team);
        if ($project->getId() === null) $this->entityManager->persist($project);
        $this->entityManager->flush();
    }

    public function updateDetails(Project $project, array $data): void
    {
        $hasName = array_key_exists('name', $data);
        $hasDeadline = array_key_exists('deadline', $data);
        $hasPriority = array_key_exists('priority', $data);
        $hasEstimatedMinutes = array_key_exists('estimatedMinutes', $data);
        $hasEstimatedBudget = array_key_exists('estimatedBudget', $data);
        if (!$hasName && !$hasDeadline && !$hasPriority && !$hasEstimatedMinutes && !$hasEstimatedBudget) {
            throw new \InvalidArgumentException('project.nothing_to_update');
        }
        // Validate every submitted field before changing any value.
        $name = $hasName ? $this->validateName($data['name']) : null;
        $deadline = $hasDeadline ? $this->validateDeadline($data['deadline']) : null;
        $priority = $hasPriority ? $this->validatePriority($data) : null;
        $hasEstimate = $hasEstimatedMinutes || $hasEstimatedBudget;
        // A terminal cell saves one side of the estimate; the other side follows through the project rate.
        $estimate = $hasEstimate ? $this->estimateCalculator->link(
            $hasEstimatedMinutes ? $this->validateEstimatedMinutes($data) : $project->getEstimatedMinutes(),
            $hasEstimatedBudget ? $this->validateEstimatedBudget($data) : $project->getEstimatedBudget(),
            $project->getRate(),
            !$hasEstimatedMinutes,
        ) : null;
        if ($hasName) $project->setName($name);
        if ($hasDeadline) $project->setDeadline($deadline);
        if ($hasPriority) $project->setPriority($priority);
        if ($hasEstimate) $project->setEstimatedTime($estimate[0])->setEstimatedBudget($estimate[1]);
        $this->entityManager->flush();
    }

    // Only the stored enum values are accepted, so the GUI select and terminal text share one rule.
    private function validatePriority(array $data): Priority
    {
        $priority = Priority::tryFrom($this->text($data, 'priority'));
        if (!$priority) $this->invalid('priority');

        return $priority;
    }

    // Whole minutes keep the stored precision; an empty value clears the estimate.
    private function validateEstimatedMinutes(array $data): ?int
    {
        $minutes = $this->text($data, 'estimatedMinutes');
        if ($minutes === '') return null;
        if (!ctype_digit($minutes) || (float) $minutes > 2147483647) $this->invalid('estimatedMinutes');

        return (int) $minutes;
    }

    // The GUI reports which of time and budget the user edited last; time is the default.
    private function validateEstimateSource(array $data): string
    {
        $source = $this->text($data, 'estimateSource');
        if ($source === '') return 'estimatedMinutes';
        if (!in_array($source, ['estimatedMinutes', 'estimatedBudget'], true)) $this->invalid('estimateSource');

        return $source;
    }

    /**
     * Links time and budget through the rate only when one of them or the rate changed,
     * so saving other fields never rewrites a budget entered before the values were linked.
     *
     * @return array{?int, ?string}
     */
    private function linkChangedEstimate(Project $project, ?int $minutes, ?string $budget, ?Rate $rate, bool $budgetIsEdited): array
    {
        $estimateUnchanged = $minutes === $project->getEstimatedMinutes()
            && $this->sameAmount($budget, $project->getEstimatedBudget())
            && $rate === $project->getRate();
        if ($estimateUnchanged && !$budgetIsEdited) return [$minutes, $project->getEstimatedBudget()];

        return $this->estimateCalculator->link($minutes, $budget, $rate, $budgetIsEdited);
    }

    // The database may return a decimal with another scale than the normalized input.
    private function sameAmount(?string $firstAmount, ?string $secondAmount): bool
    {
        if ($firstAmount === null || $secondAmount === null) return $firstAmount === $secondAmount;

        return bccomp($firstAmount, $secondAmount, 2) === 0;
    }

    // The budget stays a decimal string, so the stored value is never rounded through a float.
    // A decimal comma is accepted like a dot; an empty value clears the budget.
    private function validateEstimatedBudget(array $data): ?string
    {
        $budget = str_replace(',', '.', $this->text($data, 'estimatedBudget'));
        if ($budget === '') return null;
        if (!preg_match('/^\d{1,13}(?:\.\d{1,2})?$/D', $budget)) $this->invalid('estimatedBudget');

        [$wholeAmount, $fractionalAmount] = array_pad(explode('.', $budget, 2), 2, '');

        return $wholeAmount . '.' . str_pad($fractionalAmount, 2, '0');
    }

    private function validateDeadline(mixed $value): \DateTime
    {
        if (!is_string($value)) $this->invalid('deadline');
        $value = trim($value);
        if (!preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value)) $this->invalid('deadline');
        $deadline = \DateTime::createFromFormat('!Y-m-d', $value);
        if (!$deadline || $deadline->format('Y-m-d') !== $value) $this->invalid('deadline');

        return $deadline;
    }

    private function validateName(mixed $name): string
    {
        if (!is_string($name)) $this->invalid('name');
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 255) $this->invalid('name');

        return $name;
    }

    private function text(array $data, string $key): string
    {
        $value = $data[$key] ?? '';
        if (!is_string($value)) $this->invalid($key);
        return trim($value);
    }

    private function invalid(string $field): never
    {
        throw new \InvalidArgumentException('project.invalid.' . $field);
    }
}
