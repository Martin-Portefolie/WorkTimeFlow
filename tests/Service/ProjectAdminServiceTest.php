<?php

namespace App\Tests\Service;

use App\Entity\{Project, Client, Rate, Team};
use App\Repository\{ProjectRepository, ClientRepository, RateRepository, TeamRepository};
use App\Service\Admin\ProjectAdminService;
use App\Service\ProjectEstimateCalculator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProjectAdminServiceTest extends TestCase
{
    private function service(EntityManagerInterface $entityManager, Client $client, Rate $rate, Team $team): ProjectAdminService
    {
        $clients = $this->createStub(ClientRepository::class);
        $clients->method('find')->willReturnCallback(static fn ($id) => $id === 1 ? $client : null);
        $rates = $this->createStub(RateRepository::class);
        $rates->method('find')->willReturnCallback(static fn ($id) => $id === 1 ? $rate : null);
        $teams = $this->createStub(TeamRepository::class);
        $teams->method('find')->willReturnCallback(static fn ($id) => $id === 1 ? $team : null);
        return new ProjectAdminService($this->createStub(ProjectRepository::class), $clients, $rates, $teams, $entityManager, new ProjectEstimateCalculator());
    }

    private function rate(string $hourlyRate): Rate
    {
        return (new Rate())->setCurrency('DKK')->setValue($hourlyRate);
    }

    private function data(): array
    {
        return ['name' => ' Website ', 'description' => '', 'client' => '1', 'deadline' => '2027-02-28', 'priority' => 'high', 'rate' => '1', 'teams' => ['1'], 'estimatedBudget' => '1250,50', 'estimatedMinutes' => '90', 'archived' => '0', 'paid' => '1'];
    }

    public function testCreationSavesRelationsAndNormalizedEstimates(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('flush');
        $client = new Client(); $rate = $this->rate('200.00'); $team = new Team();
        $project = new Project();
        $this->service($entityManager, $client, $rate, $team)->save($project, $this->data());
        self::assertSame('Website', $project->getName());
        self::assertSame($client, $project->getClient());
        self::assertSame($rate, $project->getRate());
        // Time is the default edited value, so the submitted budget is replaced by 90 min × 200 / 60.
        self::assertSame('300.00', $project->getEstimatedBudget());
        self::assertSame(90, $project->getEstimatedMinutes());
        self::assertTrue($team->getProjects()->contains($project));
        self::assertTrue($project->isPaid());
    }

    public function testUpdateClearsOptionalRelationsAndEstimates(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::once())->method('flush');
        $client = new Client(); $rate = $this->rate('200.00'); $team = new Team();
        $project = (new Project())->setRate($rate)->addTeam($team)->setEstimatedBudget('12.00')->setEstimatedTime(50);
        (new \ReflectionProperty(Project::class, 'id'))->setValue($project, 1);
        $data = array_replace($this->data(), ['rate' => '', 'teams' => [], 'estimatedBudget' => '', 'estimatedMinutes' => '']);
        $this->service($entityManager, $client, $rate, $team)->save($project, $data);
        self::assertNull($project->getRate());
        self::assertNull($project->getEstimatedBudget());
        self::assertNull($project->getEstimatedMinutes());
        self::assertCount(0, $project->getTeams());
        self::assertFalse($team->getProjects()->contains($project));
    }

    public function testRenamePreservesAllOtherProjectData(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::once())->method('flush');
        $client = new Client();
        $rate = (new Rate())->setCurrency('DKK');
        $team = new Team();
        $deadline = new \DateTime('2027-03-15');
        $project = (new Project())->setName('Original')->setDescription('Keep description')
            ->setClient($client)->setRate($rate)->addTeam($team)->setDeadline($deadline)
            ->setPriority(\App\Enum\Priority::HIGH)->setEstimatedTime(91)
            ->setEstimatedBudget('1250.50')->setArchived(true)->setIsPaid(true);

        $this->service($entityManager, $client, $rate, $team)->updateDetails($project, ['name' => ' Renamed project ']);

        self::assertSame('Renamed project', $project->getName());
        self::assertSame('Keep description', $project->getDescription());
        self::assertSame($client, $project->getClient());
        self::assertSame($rate, $project->getRate());
        self::assertSame([$team], $project->getTeams()->toArray());
        self::assertSame($deadline, $project->getDeadline());
        self::assertSame(\App\Enum\Priority::HIGH, $project->getPriority());
        self::assertSame(91, $project->getEstimatedMinutes());
        self::assertSame('1250.50', $project->getEstimatedBudget());
        self::assertTrue($project->isArchived());
        self::assertTrue($project->isPaid());
    }

    public function testDeadlineUpdatePreservesNameAndEstimates(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $entityManager->expects(self::never())->method('persist');
        $project = (new Project())->setName('Original')->setEstimatedTime(91)->setEstimatedBudget('1250.50');
        $this->service($entityManager, new Client(), new Rate(), new Team())
            ->updateDetails($project, ['deadline' => ' 2028-02-29 ']);
        self::assertSame('2028-02-29', $project->getDeadline()->format('Y-m-d'));
        self::assertSame('Original', $project->getName());
        self::assertSame(91, $project->getEstimatedMinutes());
        self::assertSame('1250.50', $project->getEstimatedBudget());
    }

    public static function invalidDeadlines(): iterable
    {
        yield ['2027-02-29'];
        yield ['2028-02-30'];
        yield ['15/03/2027'];
        yield ['0999-01-01'];
        yield ["2027-01\0-01"];
        yield [''];
        yield [null];
        yield [['2027-03-15']];
    }

    #[DataProvider('invalidDeadlines')]
    public function testInvalidDeadlineDoesNotPartiallyUpdateName(mixed $deadline): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $originalDeadline = new \DateTime('2027-03-15');
        $project = (new Project())->setName('Original')->setDeadline($originalDeadline);
        try {
            $this->service($entityManager, new Client(), new Rate(), new Team())
                ->updateDetails($project, ['name' => 'Changed', 'deadline' => $deadline]);
            self::fail('Invalid deadline accepted.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('project.invalid.deadline', $exception->getMessage());
        }
        self::assertSame('Original', $project->getName());
        self::assertSame($originalDeadline, $project->getDeadline());
    }

    public function testEstimateUpdateKeepsExactMinutesAndRecalculatesBudget(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $entityManager->expects(self::never())->method('persist');
        $deadline = new \DateTime('2027-03-15');
        $rate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setDeadline($deadline)->setRate($rate)
            ->setEstimatedTime(90)->setEstimatedBudget('1250.50');
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedMinutes' => ' 1441 ']);
        self::assertSame(1441, $project->getEstimatedMinutes());
        // 1441 × 200 / 60 = 4803.333… is rounded to whole cents.
        self::assertSame('4803.33', $project->getEstimatedBudget());
        self::assertSame('Original', $project->getName());
        self::assertSame($deadline, $project->getDeadline());
        self::assertSame($rate, $project->getRate());
    }

    public function testFiveHoursAtTwoHundredGiveBudgetOneThousand(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $rate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setRate($rate);
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedMinutes' => '300']);
        self::assertSame('1000.00', $project->getEstimatedBudget());
    }

    public function testEmptyEstimateClearsEstimateAndBudget(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $rate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setRate($rate)->setEstimatedTime(90)->setEstimatedBudget('300.00');
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedMinutes' => '']);
        self::assertNull($project->getEstimatedMinutes());
        self::assertNull($project->getEstimatedBudget());
    }

    public function testEstimateWithZeroRateGivesZeroBudget(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $rate = $this->rate('0.00');
        $project = (new Project())->setName('Original')->setRate($rate)->setEstimatedBudget('1200.50');
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedMinutes' => '265']);
        self::assertSame(265, $project->getEstimatedMinutes());
        self::assertSame('0.00', $project->getEstimatedBudget());
    }

    public function testEstimateWithoutRateHasNoBudget(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $project = (new Project())->setName('Original')->setEstimatedBudget('1200.50');
        $this->service($entityManager, new Client(), new Rate(), new Team())
            ->updateDetails($project, ['estimatedMinutes' => '265']);
        self::assertSame(265, $project->getEstimatedMinutes());
        self::assertNull($project->getEstimatedBudget());
    }

    public function testBudgetIsRoundedHalfUpToWholeCents(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $rate = $this->rate('0.30');
        $project = (new Project())->setName('Original')->setRate($rate);
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedMinutes' => '1']);
        // 0.30 / 60 = 0.005 exactly.
        self::assertSame('0.01', $project->getEstimatedBudget());
    }

    public static function invalidEstimatedMinutes(): iterable
    {
        yield ['1.5'];
        yield ['2h'];
        yield ['-5'];
        yield ['2147483648'];
        yield [['90']];
    }

    #[DataProvider('invalidEstimatedMinutes')]
    public function testInvalidEstimateDoesNotPartiallyUpdateName(mixed $minutes): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $project = (new Project())->setName('Original')->setEstimatedTime(90);
        try {
            $this->service($entityManager, new Client(), new Rate(), new Team())
                ->updateDetails($project, ['name' => 'Changed', 'estimatedMinutes' => $minutes]);
            self::fail('Invalid estimate accepted.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('project.invalid.estimatedMinutes', $exception->getMessage());
        }
        self::assertSame('Original', $project->getName());
        self::assertSame(90, $project->getEstimatedMinutes());
    }

    public static function validBudgets(): iterable
    {
        yield 'six hours at 200' => ['1200', 360, '1200.00'];
        yield 'decimal comma rounds down to whole minutes' => [' 1200,5 ', 360, '1200.00'];
        yield 'half a minute or more rounds up' => ['1201.67', 361, '1203.33'];
        yield 'zero' => ['0', 0, '0.00'];
    }

    #[DataProvider('validBudgets')]
    public function testBudgetUpdateDerivesWholeMinutesAndRecalculatesBudget(string $input, int $storedMinutes, string $storedBudget): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $entityManager->expects(self::never())->method('persist');
        $deadline = new \DateTime('2027-03-15');
        $rate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setDeadline($deadline)->setRate($rate)
            ->setEstimatedTime(300)->setEstimatedBudget('1000.00');
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedBudget' => $input]);
        self::assertSame($storedMinutes, $project->getEstimatedMinutes());
        self::assertSame($storedBudget, $project->getEstimatedBudget());
        self::assertSame('Original', $project->getName());
        self::assertSame($deadline, $project->getDeadline());
        self::assertSame($rate, $project->getRate());
    }

    public function testEmptyBudgetClearsBudgetAndEstimate(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $rate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setRate($rate)->setEstimatedTime(90)->setEstimatedBudget('300.00');
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedBudget' => ' ']);
        self::assertNull($project->getEstimatedBudget());
        self::assertNull($project->getEstimatedMinutes());
    }

    public function testZeroBudgetWithZeroRateKeepsEstimate(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $rate = $this->rate('0.00');
        $project = (new Project())->setName('Original')->setRate($rate)->setEstimatedTime(265)->setEstimatedBudget('0.00');
        $this->service($entityManager, new Client(), $rate, new Team())
            ->updateDetails($project, ['estimatedBudget' => '0']);
        self::assertSame(265, $project->getEstimatedMinutes());
        self::assertSame('0.00', $project->getEstimatedBudget());
    }

    public static function budgetsThatCannotBeTurnedIntoTime(): iterable
    {
        yield 'zero rate' => ['0.00', '1200.50', 'project.invalid.budget_with_zero_rate'];
        yield 'no rate' => [null, '1200.50', 'project.invalid.budget_without_rate'];
        yield 'more minutes than can be stored' => ['200.00', '9999999999999.99', 'project.invalid.budget_too_large'];
    }

    #[DataProvider('budgetsThatCannotBeTurnedIntoTime')]
    public function testPositiveBudgetIsRejectedWhenTimeCannotBeDerived(?string $hourlyRate, string $budget, string $error): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $rate = $hourlyRate === null ? null : $this->rate($hourlyRate);
        $project = (new Project())->setName('Original')->setRate($rate)->setEstimatedTime(265)->setEstimatedBudget('0.00');
        try {
            $this->service($entityManager, new Client(), new Rate(), new Team())
                ->updateDetails($project, ['name' => 'Changed', 'estimatedBudget' => $budget]);
            self::fail('Budget accepted without a way to derive the time.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame($error, $exception->getMessage());
        }
        self::assertSame('Original', $project->getName());
        self::assertSame(265, $project->getEstimatedMinutes());
        self::assertSame('0.00', $project->getEstimatedBudget());
    }

    public function testGuiSaveWithNewRateRecalculatesBudgetFromTime(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $oldRate = $this->rate('100.00'); $newRate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setRate($oldRate)->setEstimatedTime(300)->setEstimatedBudget('500.00');
        (new \ReflectionProperty(Project::class, 'id'))->setValue($project, 1);
        $data = array_replace($this->data(), ['estimatedMinutes' => '300', 'estimatedBudget' => '500.00']);
        $this->service($entityManager, new Client(), $newRate, new Team())->save($project, $data);
        self::assertSame($newRate, $project->getRate());
        self::assertSame(300, $project->getEstimatedMinutes());
        self::assertSame('1000.00', $project->getEstimatedBudget());
    }

    public function testGuiSaveWithEditedBudgetDerivesTime(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $rate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setRate($rate)->setEstimatedTime(300)->setEstimatedBudget('1000.00');
        (new \ReflectionProperty(Project::class, 'id'))->setValue($project, 1);
        $data = array_replace($this->data(), ['estimatedMinutes' => '300', 'estimatedBudget' => '1200', 'estimateSource' => 'estimatedBudget']);
        $this->service($entityManager, new Client(), $rate, new Team())->save($project, $data);
        self::assertSame(360, $project->getEstimatedMinutes());
        self::assertSame('1200.00', $project->getEstimatedBudget());
    }

    public function testGuiSaveOfOtherFieldsKeepsUnlinkedOlderBudget(): void
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $rate = $this->rate('200.00');
        $project = (new Project())->setName('Original')->setRate($rate)->setEstimatedTime(90)->setEstimatedBudget('1250.5');
        (new \ReflectionProperty(Project::class, 'id'))->setValue($project, 1);
        $this->service($entityManager, new Client(), $rate, new Team())->save($project, $this->data());
        self::assertSame('Website', $project->getName());
        self::assertSame(90, $project->getEstimatedMinutes());
        self::assertSame('1250.5', $project->getEstimatedBudget());
    }

    public static function invalidBudgets(): iterable
    {
        yield ['-1'];
        yield ['1.001'];
        yield ['1,2,3'];
        yield ['1 200'];
        yield ['10000000000000'];
        yield ['DKK 100'];
        yield [['100']];
    }

    #[DataProvider('invalidBudgets')]
    public function testInvalidBudgetDoesNotPartiallyUpdateName(mixed $budget): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $project = (new Project())->setName('Original')->setEstimatedBudget('1250.50');
        try {
            $this->service($entityManager, new Client(), new Rate(), new Team())
                ->updateDetails($project, ['name' => 'Changed', 'estimatedBudget' => $budget]);
            self::fail('Invalid budget accepted.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('project.invalid.estimatedBudget', $exception->getMessage());
        }
        self::assertSame('Original', $project->getName());
        self::assertSame('1250.50', $project->getEstimatedBudget());
    }

    public function testPriorityUpdateKeepsOtherData(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $entityManager->expects(self::never())->method('persist');
        $deadline = new \DateTime('2027-03-15');
        $project = (new Project())->setName('Original')->setDeadline($deadline)
            ->setEstimatedTime(90)->setEstimatedBudget('1250.50');
        $this->service($entityManager, new Client(), new Rate(), new Team())
            ->updateDetails($project, ['priority' => ' critical ']);
        self::assertSame(\App\Enum\Priority::CRITICAL, $project->getPriority());
        self::assertSame('Original', $project->getName());
        self::assertSame($deadline, $project->getDeadline());
        self::assertSame(90, $project->getEstimatedMinutes());
        self::assertSame('1250.50', $project->getEstimatedBudget());
    }

    public static function invalidPriorities(): iterable
    {
        yield [''];
        yield ['urgent'];
        yield ['HIGH'];
        yield ['høj'];
        yield ['3'];
        yield [null];
        yield [['high']];
    }

    #[DataProvider('invalidPriorities')]
    public function testInvalidPriorityDoesNotPartiallyUpdateName(mixed $priority): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $project = (new Project())->setName('Original');
        try {
            $this->service($entityManager, new Client(), new Rate(), new Team())
                ->updateDetails($project, ['name' => 'Changed', 'priority' => $priority]);
            self::fail('Invalid priority accepted.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('project.invalid.priority', $exception->getMessage());
        }
        self::assertSame('Original', $project->getName());
        self::assertSame(\App\Enum\Priority::MEDIUM, $project->getPriority());
    }

    public static function invalidNames(): iterable
    {
        yield [''];
        yield [' x '];
        yield [str_repeat('x', 256)];
        yield [null];
        yield [['Unexpected array']];
    }

    #[DataProvider('invalidNames')]
    public function testInvalidRenameDoesNotMutateProject(mixed $name): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $project = (new Project())->setName('Original');
        try {
            $this->service($entityManager, new Client(), new Rate(), new Team())->updateDetails($project, ['name' => $name]);
            self::fail('Invalid name accepted.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('project.invalid.name', $exception->getMessage());
        }
        self::assertSame('Original', $project->getName());
    }

    public static function invalidValues(): iterable
    {
        yield ['name', 'x'];
        yield ['description', str_repeat('x', 256)];
        yield ['client', '999'];
        yield ['deadline', '2027-02-30'];
        yield ['priority', 'unknown'];
        yield ['rate', '999'];
        yield ['teams', ['999']];
        yield ['teams', '1'];
        yield ['estimatedBudget', '-1'];
        yield ['estimatedBudget', '1.001'];
        yield ['estimatedMinutes', '-1'];
        yield ['estimatedMinutes', '2147483648'];
        yield ['estimateSource', 'rate'];
        yield ['archived', 'yes'];
        yield ['paid', ['1']];
    }

    #[DataProvider('invalidValues')]
    public function testInvalidInputDoesNotMutateExistingProject(string $field, mixed $value): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $entityManager->expects(self::never())->method('persist');
        $client = new Client(); $rate = $this->rate('200.00'); $team = new Team();
        $project = (new Project())->setName('Original')->setClient($client)->setRate($rate)->addTeam($team);
        $data = $this->data(); $data[$field] = $value;
        try {
            $this->service($entityManager, $client, $rate, $team)->save($project, $data);
            self::fail('Invalid data accepted.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('project.invalid.' . $field, $exception->getMessage());
        }
        self::assertSame('Original', $project->getName());
        self::assertSame($rate, $project->getRate());
        self::assertTrue($project->getTeams()->contains($team));
    }
}
