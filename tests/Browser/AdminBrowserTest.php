<?php

namespace App\Tests\Browser;

use App\Entity\Client as Customer;
use App\Entity\Company;
use App\Entity\Project;
use App\Entity\Rate;
use App\Entity\User;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverKeys;
use Facebook\WebDriver\WebDriverSelect;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Panther\Client;
use Symfony\Component\Panther\PantherTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminBrowserTest extends PantherTestCase
{
    private Client $browser;
    private string $password;
    private int $customerId;
    private int $activeProjectId;
    private int $inactiveProjectId;
    private int $memberId;
    private int $teamId;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $connection = $entityManager->getConnection();
        // Refuse any schema reset unless the dedicated browser bootstrap owns this database.
        $expected = $_SERVER['PANTHER_TEST_DATABASE'] ?? '';
        if (!$connection->getDatabasePlatform() instanceof SQLitePlatform || $expected === ''
            || ($connection->getParams()['path'] ?? '') !== $expected
            || !str_starts_with($expected, dirname(__DIR__, 2) . '/var/browser-tests/')) {
            throw new \RuntimeException('Browser tests require the isolated database from phpunit.panther.xml.');
        }
        $schema = new SchemaTool($entityManager);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schema->dropSchema($metadata);
        $schema->createSchema($metadata);

        $this->password = bin2hex(random_bytes(16));
        $admin = (new User())->setEmail('panther@example.test')->setUsername('Panther admin')->setRoles(['ROLE_ADMIN']);
        $admin->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($admin, $this->password));
        $member = (new User())->setEmail('member@example.test')->setUsername('Existing member')
            ->setRoles(['ROLE_USER'])->setIsActive(false)->setPassword($admin->getPassword());
        $company = (new Company())->setName('Panther company');
        $rate = (new Rate())->setCurrency('DKK')->setName('Standard')->setValue('1250.75')->setCompany($company);
        $hourlyRate = (new Rate())->setCurrency('DKK')->setName('Hourly 30')->setValue('30.00')->setCompany($company);
        $customer = (new Customer())->setName('Existing client')->setContactPerson('Alice')
            ->setContactEmail('alice@example.test')->setContactPhone('+45 12 34 56 78')
            ->setAdress('Test street 12')->setPostalCode('0123')->setCity('Aarhus')->setCountry('Danmark');
        $team = (new \App\Entity\Team())->setName('Project team');
        $active = (new Project())->setEstimatedTime(90)->setName('Active website')->setClient($customer)->setRate($rate)->setDeadline(new \DateTime('-1 day'));
        $inactive = (new Project())->setName('Archived website')->setClient($customer)->setArchived(true)->setDeadline(new \DateTime('-1 month'));
        $todo = (new \App\Entity\Todo())->setName('Browser task')->setDateStart(new \DateTime('2026-10-01'))->setDateEnd(new \DateTime('2026-10-02'));
        $log = (new \App\Entity\Timelog())->setUser($member)->setDate(new \DateTime('2026-10-01'))->setTotalMinutes(60)->setDescription('Browser work');
        $active->addTodo($todo);
        $todo->addTimelog($log);
        foreach ([$admin, $member, $company, $rate, $hourlyRate, $customer, $team, $active, $inactive, $todo, $log] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        self::assertSame(1, $company->getId());
        $this->customerId = $customer->getId();
        $this->activeProjectId = $active->getId();
        $this->inactiveProjectId = $inactive->getId();
        $this->memberId = $member->getId();
        $this->teamId = $team->getId();
        self::ensureKernelShutdown();

        $this->browser = self::createPantherClient([
            'browser' => self::CHROME,
            'router' => __DIR__ . '/router.php',
        ]);
        $this->browser->manage()->window()->setSize(new \Facebook\WebDriver\WebDriverDimension(1600, 1000));
        $this->browser->getWebDriver()->manage()->deleteAllCookies();
    }

    protected function tearDown(): void
    {
        // Only remove an upload belonging to this run's isolated company.
        if (self::$kernel !== null) {
            $entityManager = self::getContainer()->get(EntityManagerInterface::class);
            $entityManager->clear();
            $logo = $entityManager->find(Company::class, 1)?->getLogo();
            if ($logo && preg_match('#^uploads/company/[a-f0-9]{32}\.(png|jpg|jpeg|webp)$#', $logo)) {
                $file = dirname(__DIR__, 2) . '/public/' . $logo;
                if (is_file($file)) unlink($file);
            }
        }
        parent::tearDown();
    }

    public static function locales(): iterable
    {
        yield 'Danish' => ['da'];
        yield 'English' => ['en'];
    }

    #[DataProvider('locales')]
    public function testProfileDashboardOpensMyProjectAndCurrentWeek(string $locale): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'panther@example.test']);
        $team = $entityManager->find(\App\Entity\Team::class, $this->teamId);
        $project = $entityManager->find(Project::class, $this->activeProjectId);
        $team->addUser($user);
        $project->addTeam($team);
        $project->getTodos()->first()->setStatus(\App\Enum\TodoStatus::PENDING)->moveTo(\App\Enum\TodoStatus::IN_PROGRESS, $user);
        $backlog = (new \App\Entity\Todo())->setName('Unclaimed task')->setStatus(\App\Enum\TodoStatus::BACKLOG);
        $project->addTodo($backlog);
        $entityManager->persist($backlog);
        $entityManager->flush();

        $this->login($locale);
        $this->browser->request('GET', '/' . $locale . '/profile/?date=2021-01-01');
        $this->browser->waitForVisibility('[data-testid="profile-week"][data-date="2021-01-01"]');
        $this->browser->executeScript('window.pantherPageMarker = "same-document";');
        $this->click('[data-testid="profile-nav-dashboard"]');
        $greeting = $locale === 'da' ? 'God arbejdsdag, Panther' : 'Have a good day, Panther';
        $this->browser->waitForElementToContain('[data-testid="profile-greeting"]', $greeting);
        self::assertSame('1', $this->browser->executeScript('return document.querySelector("[data-testid=profile-metric-active_todos]").textContent;'));
        $this->click('[data-testid="profile-dashboard-project-' . $this->activeProjectId . '"]');
        $this->browser->waitForVisibility('[data-testid="test-board"]');
        self::assertSame((string) $this->activeProjectId, $this->value('[data-testid="test-project"]'));
        $columns = '[data-testid="profile-kanban-columns"]';
        $myColumn = $columns . ' [data-mine]:not([hidden])';
        $card = '[data-testid="test-todo-' . $backlog->getId() . '"]';
        $this->browser->waitForVisibility($myColumn);
        self::assertSame(5, count($this->browser->getWebDriver()->findElements(
            WebDriverBy::cssSelector($columns . ' > [data-status]:not([hidden])')
        )));
        $this->click('[data-testid="test-status-backlog"] ' . $card . ' [data-claim]');
        $this->browser->waitForVisibility($myColumn . ' ' . $card);
        $this->browser->waitForElementToContain($myColumn . ' [data-gui--project-board-target="columnCount"]', '2');
        $this->click('[data-testid="profile-nav-dashboard"]');
        $this->browser->waitForElementToContain('[data-testid="profile-metric-active_todos"]', '2');
        $this->click('[data-testid="profile-dashboard-time"]');
        $this->browser->waitForVisibility('[data-testid="profile-week"][data-current-week="true"]');
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
    }

    #[DataProvider('locales')]
    public function testKanbanStartsWithAllAccessibleProjects(string $locale): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'panther@example.test']);
        $team = $entityManager->find(\App\Entity\Team::class, $this->teamId);
        $team->addUser($user);
        $website = $entityManager->find(Project::class, $this->activeProjectId);
        $website->addTeam($team);
        $portal = (new Project())->setName('Portal')->setClient($website->getClient())
            ->setDeadline(new \DateTime('+1 month'))->addTeam($team);
        $portalTask = (new \App\Entity\Todo())->setName('Portal task');
        $portal->addTodo($portalTask);
        $website->getTodos()->first()->moveTo(\App\Enum\TodoStatus::IN_PROGRESS, $user);
        $portalTask->moveTo(\App\Enum\TodoStatus::IN_PROGRESS, $user);
        $entityManager->persist($portal);
        $entityManager->persist($portalTask);
        $entityManager->flush();

        $this->login($locale);
        $this->browser->request('GET', '/' . $locale . '/profile/');
        $this->click('[data-testid="profile-nav-kanban"]');
        $filter = '[data-testid="test-project"]';
        $mine = '[data-testid="profile-kanban-mine"]';
        $portalCard = $mine . ' [data-testid="test-todo-' . $portalTask->getId() . '"]';
        $this->browser->waitForVisibility($portalCard . ' [data-project-label]');
        $this->browser->executeScript('window.pantherPageMarker = "same-document";');
        $this->click('[data-testid="todo-details-' . $portalTask->getId() . '"]');
        $this->browser->waitForVisibility('[data-testid="todo_details_description-editor"] [contenteditable="true"]');
        $this->browser->waitForVisibility('[data-testid="todo-details-content"] .dropzone-container');
        $this->click('[data-testid="todo-details-close"]');
        $this->browser->waitForInvisibility('[data-testid="todo-details-dialog"]');
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
        self::assertSame('', $this->value($filter));
        $this->browser->waitForElementToContain($mine, 'Browser task');
        $this->select($filter, (string) $website->getId());
        self::assertFalse($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($portalCard))->isDisplayed());
        $this->select($filter, '');
        $this->browser->waitForVisibility($portalCard);
        $this->click('[data-testid="test-new-todo"]');
        $projectChoice = '[data-testid="new-todo-project"]';
        self::assertSame('', $this->value($projectChoice));
        $this->select($projectChoice, (string) $portal->getId());
        $this->fill('[data-testid="new-todo-name"]', 'New portal task');
        $this->click('[data-testid="new-todo-save"]');
        $this->browser->waitForElementToContain('[data-testid="test-status-backlog"] [data-project-id="' . $portal->getId() . '"]', 'New portal task');
        self::assertSame('', $this->value($filter));
    }

    #[DataProvider('locales')]
    public function testProfileNavigationKeepsTerminalDraftOnSamePage(string $locale): void
    {
        $this->login($locale);
        $this->browser->request('GET', '/' . $locale . '/profile/');
        $this->browser->waitForVisibility('[data-testid="profile-panel-dashboard"]');
        $this->browser->executeScript('window.pantherPageMarker = "same-document";');
        $toggle = '[data-testid="profile-terminal-toggle"]';
        $command = '[data-testid="profile-command"]';
        $modifier = $this->browser->executeScript('return navigator.platform.startsWith("Mac") ? "CMD" : "CTRL";');
        $this->browser->waitForElementToContain($toggle . ' kbd:first-of-type', $modifier);
        $this->browser->waitForElementToContain($toggle . ' kbd:last-of-type', '.');
        $this->click($toggle . '[aria-expanded="false"]');
        $this->browser->waitForVisibility($command . ':focus');
        self::assertSame([$modifier === 'CMD' ? '⌘' : 'Ctrl', '.'], $this->browser->executeScript(
            'return Array.from(document.querySelectorAll("[data-testid=profile-terminal-shortcut] kbd"), key => key.textContent);'
        ));
        self::assertTrue($this->browser->executeScript(
            'return document.querySelector("[data-testid=profile-terminal]").offsetWidth === document.documentElement.clientWidth;'
        ));
        $this->browser->wait()->until(fn () => $this->browser->executeScript(<<<'JS'
            const terminal = document.querySelector('[data-testid="profile-terminal"]').getBoundingClientRect();
            const expand = document.querySelector('[data-testid="terminal-fullscreen-toggle"]').getBoundingClientRect();
            const content = document.querySelector('[data-testid="profile-content"]');
            return terminal.height <= window.innerHeight * 0.55 + 2
                && content.getBoundingClientRect().top >= terminal.bottom && !content.inert
                && Math.abs(terminal.right - expand.right) < 16 && Math.abs(terminal.bottom - expand.bottom) < 16;
            JS));
        $this->fill($command, 'draft');

        foreach (['kanban', 'time', 'account', 'dashboard'] as $section) {
            $navigation = '[data-testid="profile-nav-' . $section . '"]';
            $this->click($navigation);
            $this->browser->waitForVisibility($navigation . '[aria-current="page"]');
            $this->browser->waitForVisibility('[data-testid="profile-panel-' . $section . '"]');
            $this->browser->waitForInvisibility($command);
            $this->click($toggle . '[aria-expanded="false"]');
            $this->browser->waitForVisibility($command . ':focus');
            self::assertSame('draft', $this->value($command));
        }

        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($command))->sendKeys(WebDriverKeys::ESCAPE);
        $this->browser->waitForVisibility($toggle . '[aria-expanded="false"]:focus');
        $this->click($toggle);
        self::assertSame('draft', $this->value($command));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
    }

    #[DataProvider('locales')]
    public function testInlineUsersAndCreation(string $locale): void
    {
        $this->login($locale);
        $this->click('[data-testid="nav-users"]');
        $this->browser->waitForVisibility('[data-testid="users-panel"]');
        self::assertSelectorExists('[data-testid="nav-users"][aria-current="page"]');
        $row = '[data-user-row="' . $this->memberId . '"]';
        self::assertSame('0', $this->value($row . ' [data-testid="user-field-active"]'));
        self::assertSelectorExists('[data-user-row="1"] [data-testid="user-field-role"][disabled]');
        self::assertSelectorExists('[data-user-row="1"] [data-testid="user-field-active"][disabled]');
        (new WebDriverSelect($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' [data-testid="user-field-role"]'))))->selectByValue('ROLE_ADMIN');
        (new WebDriverSelect($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' [data-testid="user-field-active"]'))))->selectByValue('1');
        $this->fill($row . ' [data-testid="user-field-username"]', 'Updated member');
        $this->fill($row . ' [data-testid="user-field-email"]', 'UPDATED@example.test');
        $this->click($row . ' [data-testid="user-save"]');
        $this->saved($row, $locale);
        self::assertSame('updated@example.test', $this->value($row . ' [data-testid="user-field-email"]'));

        $this->fill($row . ' [data-testid="user-field-username"]', 'Must not persist');
        $this->fill($row . ' [data-testid="user-field-email"]', 'PANTHER@example.test');
        $this->click($row . ' [data-testid="user-save"]');
        $this->browser->waitForVisibility($row . ' [data-testid="save-status"][data-state="error"]');

        $this->click('[data-testid="user-create"]');
        $this->click('[data-testid="user-create"]');
        $draft = '[data-user-row="new"]';
        self::assertCount(1, $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector($draft)));
        foreach (['username' => 'New member', 'email' => 'new@example.test'] as $field => $value) {
            $this->fill($draft . ' [data-testid="user-field-' . $field . '"]', $value);
        }
        $this->click($draft . ' [data-testid="user-save"]');
        $this->browser->waitForInvisibility($draft);
        self::assertSame('New member', $this->value('[data-testid="user-rows"] > tr:first-child input[name="username"]'));
        self::assertSelectorNotExists('[data-testid="user-field-password"]');
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));

        $this->click('[data-testid="user-create"]');
        $this->click($draft . ' [data-testid="user-cancel"]');
        $this->browser->waitForInvisibility($draft);
        $this->click('[data-testid="nav-dashboard"]');
        $this->browser->waitForVisibility('[data-testid="company-name-input"]');
        $this->click('[data-testid="nav-users"]');
        $this->browser->waitForVisibility('[data-testid="users-panel"]');
        self::assertSame('Updated member', $this->value($row . ' [data-testid="user-field-username"]'));
        self::assertSame('updated@example.test', $this->value($row . ' [data-testid="user-field-email"]'));
        self::assertSelectorExists('input[value="new@example.test"]');
        self::assertSame('ROLE_ADMIN', $this->value($row . ' [data-testid="user-field-role"]'));
        self::assertSame('1', $this->value($row . ' [data-testid="user-field-active"]'));

        // The generated password is only sent by email, never returned to the GUI.
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $createdUser = $entityManager->getRepository(User::class)->findOneBy(['email' => 'new@example.test']);
        self::assertNotNull($createdUser);
        self::assertSame(['ROLE_USER'], $createdUser->getRoles());
        self::assertTrue($createdUser->isActive());
        self::assertNotEmpty($createdUser->getPassword());
        self::assertStringNotContainsString($createdUser->getPassword(), $this->browser->getWebDriver()->getPageSource());
    }

    #[DataProvider('locales')]
    public function testInlineProjectsAndRelations(string $locale): void
    {
        $this->login($locale);
        $this->click('[data-testid="nav-projects"]');
        $this->browser->waitForVisibility('[data-testid="projects-panel"]');
        $row = '[data-project-row="' . $this->activeProjectId . '"]';
        $this->browser->waitForVisibility($row . ' [data-testid="project-field-deadline"]');
        self::assertSelectorTextContains($row . ' [data-testid="project-overdue"]', $locale === 'da' ? 'overskredet' : 'passed');
        self::assertSelectorNotExists('[data-project-row="' . $this->inactiveProjectId . '"] [data-testid="project-overdue"]');
        $this->fill($row . ' [data-testid="project-field-name"]', 'Updated website');
        $this->projectDialog($row, 'details');
        $this->select($row . ' [data-testid="project-field-priority"]', 'high');
        $this->select($row . ' [data-testid="project-field-archived"]', '1');
        $this->closeProjectDialog($row);
        $this->projectDialog($row, 'budget');
        self::assertSame('90', $this->value($row . ' [data-testid="project-field-estimatedMinutes"]'));
        self::assertSelectorTextContains($row . ' [data-testid="project-estimated-time"]', '1h 30m');
        $slider = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' [data-testid="project-field-estimatedHours"]'));
        $slider->sendKeys([WebDriverKeys::HOME, WebDriverKeys::ARROW_RIGHT]);
        self::assertSame('300', $this->value($row . ' [data-testid="project-field-estimatedMinutes"]'));
        self::assertSelectorTextContains($row . ' [data-testid="project-estimated-time"]', '5h');
        self::assertSame('6253.75', $this->value($row . ' [data-testid="project-field-estimatedBudget"]'));
        // A typed budget sets the time at once: 7504.50 / 1250.75 per hour = 6 hours.
        $this->fill($row . ' [data-testid="project-field-estimatedBudget"]', '7504,50');
        self::assertSame('360', $this->value($row . ' [data-testid="project-field-estimatedMinutes"]'));
        self::assertSelectorTextContains($row . ' [data-testid="project-estimated-time"]', '6h 0m');
        $this->closeProjectDialog($row);
        $this->projectDialog($row, 'teams');
        $this->click($row . ' [data-testid="project-field-team"][value="' . $this->teamId . '"]');
        $this->click($row . ' dialog[open] [data-testid="project-dialog-save"]');
        $this->saved($row . ' dialog[open]', $locale);
        $this->browser->waitForVisibility($row . ' [data-testid="project-dialog-teams"][open]');
        $this->closeProjectDialog($row);
        self::assertSame('high', $this->value($row . ' [data-testid="project-field-priority"]'));
        self::assertSame('1', $this->value($row . ' [data-testid="project-field-archived"]'));

        $this->projectDialog($row, 'budget');
        self::assertSelectorTextContains($row . ' [data-testid="project-time-used"]', '1h 0m');
        self::assertSelectorTextContains($row . ' [data-testid="project-time-remaining"]', '5h 0m');
        self::assertSame('7504.50', $this->value($row . ' [data-testid="project-field-estimatedBudget"]'));
        // Tampering with the hidden minutes must still be rejected by the server.
        $this->browser->executeScript('document.querySelector("[data-project-row=\"' . $this->activeProjectId . '\"] input[name=estimatedMinutes]").value = "-1";');
        $this->click($row . ' dialog[open] [data-testid="project-dialog-save"]');
        $this->browser->waitForVisibility($row . ' dialog[open] [data-testid="save-status"][data-state="error"]');
        $this->closeProjectDialog($row);
        $this->projectDialog($row, 'todos');
        $this->click($row . ' [data-testid="project-todo"] summary');
        self::assertSelectorTextContains($row . ' [data-testid="project-timelog"]', 'Existing member');
        self::assertSelectorTextContains($row . ' [data-testid="project-timelog"]', 'Browser work');
        $this->browser->getWebDriver()->getKeyboard()->pressKey(WebDriverKeys::ESCAPE);
        $this->browser->waitForInvisibility($row . ' dialog[open]');

        $this->click('[data-testid="project-create"]');
        $this->click('[data-testid="project-create"]');
        $draft = '[data-project-row="new"]';
        self::assertCount(1, $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector($draft)));
        $this->fill($draft . ' [data-testid="project-field-name"]', 'New project');
        $this->select($draft . ' [data-testid="project-field-client"]', (string) $this->customerId);
        // The required deadline stays visible in the row.
        $this->click($draft . ' [data-testid="project-save"]');
        self::assertSelectorNotExists($draft . ' dialog[open]');
        $this->browser->executeScript('document.querySelector("[data-project-row=new] input[name=deadline]").value = "2027-03-15";');
        $this->projectDialog($draft, 'budget');
        $this->select($draft . ' [data-testid="project-field-rate"]', '1');
        $this->closeProjectDialog($draft);
        $this->click($draft . ' [data-testid="project-save"]');
        $this->browser->waitForInvisibility($draft);
        self::assertSame('New project', $this->value('[data-testid="project-rows"] > tr:first-child input[name="name"]'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
        $this->click('[data-testid="project-create"]');
        $this->click($draft . ' [data-testid="project-cancel"]');
        $this->browser->waitForInvisibility($draft);

        $this->openClients();
        $client = '[data-client-row="' . $this->customerId . '"]';
        $this->click($client . ' [data-testid="client-projects-open"]');
        $dialog = $client . ' [data-testid="client-projects-dialog"][open]';
        self::assertSelectorTextContains($dialog . ' [data-testid="client-projects-inactive"]', 'Updated website');
        $this->click($dialog . ' [data-project-id="' . $this->activeProjectId . '"]');
        $this->browser->waitForVisibility('[data-testid="projects-panel"]');
        $this->projectDialog($row, 'budget');
        self::assertSame('7504.50', $this->value($row . ' [data-testid="project-field-estimatedBudget"]'));
        self::assertSame('360', $this->value($row . ' [data-testid="project-field-estimatedMinutes"]'));
        $this->select($row . ' [data-testid="project-field-rate"]', '');
        $this->closeProjectDialog($row);
        $this->projectDialog($row, 'teams');
        self::assertTrue($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' [data-testid="project-field-team"]'))->isSelected());
        $this->click($row . ' [data-testid="project-field-team"]');
        $this->click($row . ' dialog[open] [data-testid="project-dialog-save"]');
        $this->saved($row . ' dialog[open]', $locale);
        $this->browser->waitForVisibility($row . ' dialog[open]');
        $this->closeProjectDialog($row);
        $this->click('[data-testid="nav-dashboard"]');
        $this->browser->waitForVisibility('[data-testid="company-name-input"]');
        $this->click('[data-testid="nav-projects"]');
        $this->browser->waitForVisibility('[data-testid="projects-panel"]');
        $this->projectDialog($row, 'teams');
        self::assertFalse($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' [data-testid="project-field-team"]'))->isSelected());
        self::assertSame('', $this->value($row . ' [data-testid="project-field-rate"]'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
        $this->closeProjectDialog($row);
    }

    #[DataProvider('locales')]
    public function testBudgetAndTimeFollowEachOtherAtThirtyPerHour(string $locale): void
    {
        $this->login($locale);
        $this->click('[data-testid="nav-projects"]');
        $this->browser->waitForVisibility('[data-testid="projects-panel"]');
        $row = '[data-project-row="' . $this->activeProjectId . '"]';
        $budget = $row . ' [data-testid="project-field-estimatedBudget"]';
        $minutes = $row . ' [data-testid="project-field-estimatedMinutes"]';
        $translator = self::getContainer()->get('translator');
        $this->projectDialog($row, 'budget');
        // A new rate recalculates the budget from the existing 90 minutes, even between slider steps.
        $this->select($row . ' [data-testid="project-field-rate"]', '2');
        self::assertSame('45.00', $this->value($budget));
        $slider = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' [data-testid="project-field-estimatedHours"]'));
        $slider->sendKeys([WebDriverKeys::HOME, WebDriverKeys::ARROW_RIGHT]);
        self::assertSame('150.00', $this->value($budget));
        // 30.26 / 30 per hour = 60.52 minutes, rounded to 61; the budget then follows the 61 minutes.
        $this->fill($budget, '30,26');
        self::assertSame('61', $this->value($minutes));
        self::assertSelectorTextContains($row . ' [data-testid="project-estimated-time"]', '1h 1m');
        $this->click($row . ' [data-testid="project-calculate-budget"]');
        self::assertSame('30.50', $this->value($budget));
        self::assertSelectorTextContains($row . ' [data-testid="project-calculation-status"]', '30.50');
        // Without a rate there is no budget, and a typed budget cannot set the time.
        $this->select($row . ' [data-testid="project-field-rate"]', '');
        self::assertSame('', $this->value($budget));
        $this->click($row . ' [data-testid="project-calculate-budget"]');
        self::assertSelectorTextContains($row . ' [data-testid="project-calculation-status"]', $locale === 'da' ? 'Vælg en rate' : 'Choose a rate');
        $this->fill($budget, '100');
        self::assertSame('61', $this->value($minutes));
        self::assertSelectorTextContains($row . ' [data-testid="project-calculation-status"]', $translator->trans('project.invalid.budget_without_rate', [], null, $locale));
        $this->click($row . ' dialog[open] [data-testid="project-dialog-save"]');
        $this->browser->waitForVisibility($row . ' dialog[open] [data-testid="save-status"][data-state="error"]');
        self::assertSelectorTextContains($row . ' dialog[open] [data-testid="save-status"]', $translator->trans('project.invalid.budget_without_rate', [], null, $locale));
        $this->closeProjectDialog($row);
    }

    private function projectDialog(string $row, string $category): void
    {
        $this->click($row . ' [data-testid="project-open-' . $category . '"]');
        $this->browser->waitForVisibility($row . ' [data-testid="project-dialog-' . $category . '"][open]');
    }

    private function closeProjectDialog(string $row): void
    {
        $this->click($row . ' dialog[open] [data-testid="project-dialog-close"]');
        $this->browser->waitForInvisibility($row . ' dialog[open]');
    }

    #[DataProvider('locales')]
    public function testTerminalTableShortcut(string $locale): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        for ($clientNumber = 1; $clientNumber <= 25; ++$clientNumber) {
            $entityManager->persist((new Customer())->setName('Scroll client ' . $clientNumber)
                ->setContactPerson('Test')->setContactEmail('scroll@example.test')->setContactPhone('12345678'));
        }
        $entityManager->flush();
        $this->login($locale);
        $terminal = '[data-terminal--terminal-target="input"]';
        $this->fill($terminal, 'c.l');
        $input = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal));
        $input->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('table[data-terminal-grid] tbody td');
        // ID and project count are read-only; client fields are not.
        self::assertSame([true, false, true], $this->browser->executeScript('const cells = document.querySelector("table[data-terminal-grid] tbody tr").cells; return [0, 1, 9].map(index => cells[index].hasAttribute("data-grid-readonly"));'));
        self::assertTrue($this->browser->executeScript('const output = document.querySelector("[data-terminal--terminal-target=output]"); const heading = output.querySelector("table thead").getBoundingClientRect(); const bounds = output.getBoundingClientRect(); return heading.top >= bounds.top && heading.bottom <= bounds.bottom;'));
        $input->sendKeys('g');
        self::assertSame('g', $this->value($terminal));
        self::assertSame(0, $this->browser->executeScript('return document.querySelectorAll("td[data-grid-active=true]").length;'));
        self::assertSame(25, $this->browser->executeScript('return document.querySelector("table[data-terminal-grid] tbody").rows.length;'));
        $firstPageIds = $this->browser->executeScript('return Array.from(document.querySelector("table[data-terminal-grid] tbody").rows, row => row.cells[0].textContent.trim());');
        $this->fill($terminal, 'c.l --page=2');
        $input->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-testid="terminal-pagination"][data-page="2"]');
        $secondPageIds = $this->browser->executeScript('return Array.from(Array.from(document.querySelectorAll("table[data-terminal-grid] tbody")).at(-1).rows, row => row.cells[0].textContent.trim());');
        self::assertCount(1, $secondPageIds);
        self::assertSame([], array_values(array_intersect($firstPageIds, $secondPageIds)));
        $this->fill($terminal, 'c.l --page=1');
        $input->sendKeys(WebDriverKeys::ENTER);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.querySelectorAll("[data-testid=terminal-pagination][data-page=\"1\"]").length;') === 2);
        // Tab moves from the command input into the latest table, then to the next cell; Esc leaves.
        $input->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor('td[data-grid-active="true"]');
        self::assertSame('TD', $this->browser->executeScript('return document.activeElement.tagName;'));
        $this->browser->getWebDriver()->getKeyboard()->sendKeys(WebDriverKeys::ARROW_RIGHT);
        self::assertSame(1, $this->browser->executeScript('return document.activeElement.cellIndex;'));
        $this->browser->getWebDriver()->getKeyboard()->sendKeys(WebDriverKeys::TAB);
        self::assertSame(2, $this->browser->executeScript('return document.activeElement.cellIndex;'));
        self::assertSame(0, $this->browser->executeScript('return document.querySelectorAll("[data-grid-editing=true]").length;'));
        $this->browser->getWebDriver()->getKeyboard()->sendKeys(WebDriverKeys::ARROW_LEFT);
        self::assertSame(1, $this->browser->executeScript('return document.activeElement.cellIndex;'));
        $this->browser->getWebDriver()->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame(0, $this->browser->executeScript('return document.querySelectorAll("td[data-grid-active=true]").length;'));
        self::assertTrue($this->browser->executeScript('return document.activeElement === document.querySelector("[data-terminal--terminal-target=input]");'));
        $this->browser->getWebDriver()->getKeyboard()->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor('td[data-grid-active="true"]');
        self::assertSame(1, $this->browser->executeScript('return document.activeElement.cellIndex;'));

        // Shift+Tab stays at the first editable cell, then crosses rows backwards without changing page.
        $this->shiftTab();
        self::assertSame(1, $this->browser->executeScript('return document.activeElement.cellIndex;'));
        $keyboard = $this->browser->getWebDriver()->getKeyboard();
        $keyboard->sendKeys(WebDriverKeys::ARROW_DOWN);
        $this->shiftTab();
        self::assertSame('contactPhone', $this->browser->executeScript('return document.activeElement.dataset.gridField;'));
        self::assertTrue($this->browser->executeScript('return document.activeElement.parentElement === Array.from(document.querySelectorAll("table[data-terminal-grid]")).at(-1).tBodies[0].rows[0];'));
        self::assertSame(3, $this->browser->executeScript('return document.querySelectorAll("table[data-terminal-grid]").length;'));

    }

    #[DataProvider('locales')]
    public function testTerminalCellEditing(string $locale): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $clientId = $entityManager->getRepository(Customer::class)->findOneBy(['name' => 'Existing client'])->getId();
        $this->login($locale);
        $this->openClients();
        $terminal = '[data-terminal--terminal-target="input"]';
        $this->fill($terminal, 'c.l');
        $input = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal));
        $input->sendKeys(WebDriverKeys::ENTER);
        $row = 'table[data-terminal-grid] tr[data-grid-id="' . $clientId . '"]';
        $this->browser->waitFor($row);
        $keyboard = $this->browser->getWebDriver()->getKeyboard();
        $editing = 'return document.querySelectorAll("[data-grid-editing=true]").length;';

        // ID is read-only, so Enter does not start editing.
        $input->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor('td[data-grid-active="true"]');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        self::assertSame(0, $this->browser->executeScript($editing));

        // Enter edits, Enter saves through the shared client service, GUI row follows.
        $keyboard->sendKeys(WebDriverKeys::ARROW_RIGHT);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-grid-editing="true"][data-grid-field="name"]');
        $keyboard->sendKeys('Renamed client');
        // Hold the response so Escape and clicking another cell cannot discard a pending save.
        $this->browser->executeScript('const originalFetch = window.fetch; window.fetch = async (...argumentsList) => { const response = await originalFetch(...argumentsList); await new Promise(resolve => { window.releaseGridSave = resolve; }); window.fetch = originalFetch; return response; };');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return typeof window.releaseGridSave === "function";'));
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        $this->click($row . ' td[data-grid-field="city"]');
        self::assertSame(1, $this->browser->executeScript($editing));
        $this->browser->executeScript('window.releaseGridSave(); delete window.releaseGridSave;');
        $this->browser->wait()->until(fn () => $this->browser->executeScript($editing) === 0);
        self::assertSame('Renamed client', trim($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' td[data-grid-field="name"]'))->getText()));
        self::assertSame('Renamed client', $this->value('[data-client-row="' . $clientId . '"] [name="name"]'));

        // Esc cancels without saving.
        for ($step = 0; $step < 6; ++$step) {
            $keyboard->sendKeys(WebDriverKeys::ARROW_RIGHT);
        }
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-grid-editing="true"][data-grid-field="contactEmail"]');
        $keyboard->sendKeys('discarded');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame(0, $this->browser->executeScript($editing));
        self::assertSame('alice@example.test', trim($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' td[data-grid-field="contactEmail"]'))->getText()));

        // Invalid input keeps the cell in edit mode and shows the translated server error.
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-grid-editing="true"][data-grid-field="contactEmail"]');
        $keyboard->sendKeys('not-an-email');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-testid="terminal-grid-error"]');
        self::assertSame(1, $this->browser->executeScript($editing));
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);

        // The saved value is the normalised value from the server.
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-grid-editing="true"][data-grid-field="contactEmail"]');
        $keyboard->sendKeys('NEW@EXAMPLE.TEST');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->wait()->until(fn () => $this->browser->executeScript($editing) === 0);
        self::assertSame('new@example.test', trim($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' td[data-grid-field="contactEmail"]'))->getText()));

        $entityManager->clear();
        $client = $entityManager->getRepository(Customer::class)->find($clientId);
        self::assertSame('Renamed client', $client->getName());
        self::assertSame('new@example.test', $client->getContactEmail());
    }

    #[DataProvider('locales')]
    public function testTerminalTabSavesAndAdvances(string $locale): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $firstClient = (new Customer())->setName('Z Tab client')->setContactPerson('Test')
            ->setContactEmail('tab@example.test')->setContactPhone('12345678');
        $entityManager->persist($firstClient);
        $entityManager->flush();
        $firstClientId = $firstClient->getId();
        $this->login($locale);
        $this->openClients();
        $terminal = '[data-terminal--terminal-target="input"]';
        $this->fill($terminal, 'c.l');
        $input = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal));
        $input->sendKeys(WebDriverKeys::ENTER);
        $row = 'table[data-terminal-grid] tr[data-grid-id="' . $firstClientId . '"]';
        $this->browser->waitFor($row);
        $input->sendKeys(WebDriverKeys::TAB);
        $keyboard = $this->browser->getWebDriver()->getKeyboard();
        $keyboard->sendKeys(WebDriverKeys::ARROW_RIGHT);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('Z Saved with Tab');

        // A slow save must finish before focus moves; repeated Tab must not skip cells.
        $this->browser->executeScript('const originalFetch = window.fetch; window.fetch = async (...argumentsList) => { const response = await originalFetch(...argumentsList); await new Promise(resolve => { window.releaseGridSave = resolve; }); window.fetch = originalFetch; return response; };');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return typeof window.releaseGridSave === "function";'));
        $keyboard->sendKeys(WebDriverKeys::TAB);
        self::assertSame('name', $this->browser->executeScript('return document.activeElement.dataset.gridField;'));
        $this->browser->executeScript('window.releaseGridSave(); delete window.releaseGridSave;');
        $this->browser->waitFor($row . ' [data-grid-field="adress"][data-grid-editing="true"]');
        self::assertSame('Z Saved with Tab', $this->value('[data-client-row="' . $firstClientId . '"] [name="name"]'));

        // Unchanged values still advance, without requiring another edit.
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($row . ' [data-grid-field="postalCode"][data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        $this->click($row . ' [data-grid-field="contactEmail"]');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('invalid-email');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor('[data-testid="terminal-grid-error"]');
        self::assertSame('contactEmail', $this->browser->executeScript('return document.activeElement.dataset.gridField;'));
        self::assertSelectorExists($row . ' [data-grid-field="contactEmail"][data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('SAVED@EXAMPLE.TEST');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($row . ' [data-grid-field="contactPhone"][data-grid-editing="true"]');
        self::assertSame('saved@example.test', $this->value('[data-client-row="' . $firstClientId . '"] [name="contactEmail"]'));

        // Skip the calculated count and the next row's ID, then stop at the end of the page.
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $nextRow = 'table[data-terminal-grid] tr[data-grid-id="' . $this->customerId . '"]';
        $this->browser->waitFor($nextRow . ' [data-grid-field="name"][data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        $this->click($nextRow . ' [data-grid-field="contactPhone"]');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys(WebDriverKeys::TAB);
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]) && !document.activeElement.hasAttribute("data-grid-editing");', [$nextRow . ' [data-grid-field="contactPhone"]']));
        $keyboard->sendKeys(WebDriverKeys::TAB);
        self::assertSame('contactPhone', $this->browser->executeScript('return document.activeElement.dataset.gridField;'));
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertTrue($this->browser->executeScript('return document.activeElement === document.querySelector("[data-terminal--terminal-target=input]");'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
        $entityManager->clear();
        $savedClient = $entityManager->find(Customer::class, $firstClientId);
        self::assertSame('Z Saved with Tab', $savedClient->getName());
        self::assertSame('saved@example.test', $savedClient->getContactEmail());
    }

    #[DataProvider('locales')]
    public function testTerminalUserCellEditing(string $locale): void
    {
        $this->login($locale);
        $this->click('[data-testid="nav-users"]');
        $this->browser->waitForVisibility('[data-testid="users-panel"]');
        $terminal = '[data-terminal--terminal-target="input"]';
        $this->fill($terminal, 'u.l --all');
        $input = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal));
        $input->sendKeys(WebDriverKeys::ENTER);
        $row = 'table[data-terminal-grid] tr[data-grid-id="' . $this->memberId . '"]';
        $guiRow = '[data-user-row="' . $this->memberId . '"]';
        $this->browser->waitFor($row);
        // ID, roles and active status are read-only in the terminal table.
        self::assertSame(['id', 'roles', 'active'], $this->browser->executeScript('return Array.from(document.querySelectorAll(arguments[0] + " td[data-grid-readonly]"), cell => ["id", "email", "username", "roles", "active"][cell.cellIndex]);', [$row]));
        $keyboard = $this->browser->getWebDriver()->getKeyboard();

        // Tab skips the member's ID; Tab while editing saves the normalised email and edits the username.
        $input->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor('td[data-grid-active="true"]');
        $keyboard->sendKeys(WebDriverKeys::ARROW_DOWN);
        $keyboard->sendKeys(WebDriverKeys::TAB);
        self::assertSame('email', $this->browser->executeScript('return document.activeElement.dataset.gridField;'));
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('MEMBER.NEW@EXAMPLE.TEST');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($row . ' [data-grid-field="username"][data-grid-editing="true"]');
        self::assertSame('member.new@example.test', trim($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' td[data-grid-field="email"]'))->getText()));
        self::assertSame('member.new@example.test', $this->value($guiRow . ' [name="email"]'));
        $keyboard->sendKeys('Terminal member');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        // Saving the final editable cell leaves it selected in the table.
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.activeElement.matches(arguments[0]) && !document.activeElement.hasAttribute("data-grid-editing");', [$row . ' [data-grid-field="username"]']));
        self::assertSame('Terminal member', $this->value($guiRow . ' [name="username"]'));

        // A duplicate email is rejected by the shared validation and keeps the cell in edit mode.
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($row . ' td[data-grid-field="username"][data-grid-active="true"]');
        $keyboard->sendKeys(WebDriverKeys::ARROW_LEFT);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('PANTHER@example.test');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-testid="terminal-grid-error"]');
        self::assertSame(self::getContainer()->get('translator')->trans('user.email_taken', [], null, $locale), trim($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'))->getText()));
        self::assertSelectorExists($row . ' [data-grid-field="email"][data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame('member.new@example.test', $this->value($guiRow . ' [name="email"]'));

        // Backwards navigation also crosses rows in the unpaginated Users table.
        $this->shiftTab();
        self::assertSame('username', $this->browser->executeScript('return document.activeElement.dataset.gridField;'));
        self::assertNotSame((string) $this->memberId, $this->browser->executeScript('return document.activeElement.parentElement.dataset.gridId;'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $member = $entityManager->find(User::class, $this->memberId);
        self::assertSame('member.new@example.test', $member->getEmail());
        self::assertSame('Terminal member', $member->getUsername());
        self::assertFalse($member->isActive());
    }

    #[DataProvider('locales')]
    public function testTerminalProjectCellEditing(string $locale): void
    {
        $this->login($locale);
        $terminal = '[data-terminal--terminal-target="input"]';
        $this->fill($terminal, 'p.l');
        $input = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal));
        $input->sendKeys(WebDriverKeys::ENTER);
        $row = 'table[data-terminal-grid] tr[data-grid-id="' . $this->activeProjectId . '"]';
        $guiRow = '[data-project-row="' . $this->activeProjectId . '"]';
        $guiName = $guiRow . ' [name="name"]';
        $guiDeadline = $guiRow . ' [name="deadline"]';
        $nameCell = $row . ' td[data-grid-field="name"]';
        $priorityCell = $row . ' td[data-grid-field="priority"]';
        $deadlineCell = $row . ' td[data-grid-field="deadline"]';
        $estimateCell = $row . ' td[data-grid-field="estimatedMinutes"]';
        $budgetCell = $row . ' td[data-grid-field="estimatedBudget"]';
        $guiBudget = $guiRow . ' [name="estimatedBudget"]';
        $guiPriority = $guiRow . ' [name="priority"]';
        $guiPriorityLabel = $guiRow . ' [data-project-priority-label]';
        $guiEstimate = $guiRow . ' [name="estimatedMinutes"]';
        $translator = self::getContainer()->get('translator');
        $this->browser->waitFor($row);
        $this->browser->waitFor($guiName);
        self::assertCount(6,$this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector($row . ' td[data-grid-readonly]')));
        $originalDeadline = $this->value($guiDeadline);
        self::assertSelectorExists($guiRow . ' [data-testid="project-overdue"]');
        $keyboard = $this->browser->getWebDriver()->getKeyboard();
        $input->sendKeys(WebDriverKeys::TAB);
        $keyboard->sendKeys(WebDriverKeys::TAB);
        self::assertSame('name', $this->browser->executeScript('return document.activeElement.dataset.gridField;'));
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys(' Renamed project ');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        // Tab saves name, skips the read-only client and opens priority with its stored enum value.
        $this->browser->waitFor($priorityCell . '[data-grid-editing="true"]');
        self::assertSame('medium', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());
        self::assertSame($translator->trans('project.priority_format', [], null, $locale), $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getAttribute('title'));
        self::assertSame('Renamed project', $this->value($guiName));
        $keyboard->sendKeys('high');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        // Tab saves priority; the GUI select and its translated row label follow.
        $this->browser->waitFor($deadlineCell . '[data-grid-editing="true"]');
        self::assertSame('HIGH', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());
        self::assertSame('high', $this->value($guiPriority));
        self::assertSame($translator->trans('project.priority.high', [], null, $locale), $this->browser->executeScript('return document.querySelector(arguments[0]).textContent.trim();', [$guiPriorityLabel]));
        // Deadline opens with its ISO value.
        self::assertSame($originalDeadline, $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($deadlineCell))->getText());
        self::assertSame('Renamed project', $this->value($guiName));
        $keyboard->sendKeys('2099-03-15');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        // Tab saves deadline and opens the estimate with its exact stored minutes.
        $this->browser->waitFor($estimateCell . '[data-grid-editing="true"]');
        self::assertSame('90', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($estimateCell))->getText());
        self::assertSame('2099-03-15', $this->value($guiDeadline));
        self::assertSame('15/03/2099', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($deadlineCell))->getText());
        self::assertSelectorNotExists($guiRow . ' [data-testid="project-overdue"]');

        // Hours notation is rejected by the shared GUI validation; Escape restores the saved minutes.
        $keyboard->sendKeys('2h');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor('[data-testid="terminal-grid-error"]');
        self::assertSame(self::getContainer()->get('translator')->trans('project.invalid.estimatedMinutes', [], null, $locale), trim($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'))->getText()));
        self::assertSelectorExists($estimateCell . '[data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame('1h 30m', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($estimateCell))->getText());
        self::assertSame('90', $this->value($guiEstimate));
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('125');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        // Tab saves the estimate and opens the budget, recalculated from it: 125 × 1250.75 / 60.
        $this->browser->waitFor($budgetCell . '[data-grid-editing="true"]');
        self::assertSame('2h 5m', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($estimateCell))->getText());
        self::assertSame('125', $this->value($guiEstimate));
        self::assertSame('2h 5m', $this->browser->executeScript('return document.querySelector(arguments[0]).textContent.trim();', [$guiRow . ' [data-testid="project-estimated-time"]']));
        self::assertSame('2605.73', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($budgetCell))->getText());
        self::assertSame('2605.73', $this->value($guiBudget));
        self::assertSame($translator->trans('project.estimated_budget_format', [], null, $locale), $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($budgetCell))->getAttribute('title'));
        // A decimal comma is accepted like in the GUI; the budget sets the time (2 hours) and the estimate cell follows.
        $keyboard->sendKeys('2501,5');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.activeElement.matches(arguments[0]) && !document.activeElement.hasAttribute("data-grid-editing");', [$budgetCell]));
        self::assertSame('2501.50', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($budgetCell))->getText());
        self::assertSame('2h 0m', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($estimateCell))->getText());
        self::assertSame('2501.50', $this->value($guiBudget));
        self::assertSame('120', $this->value($guiEstimate));
        self::assertSame('2h 0m', $this->browser->executeScript('return document.querySelector(arguments[0]).textContent.trim();', [$guiRow . ' [data-testid="project-estimated-time"]']));

        // Repeated Tab at the end stays on the budget instead of returning to the input.
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $keyboard->sendKeys(WebDriverKeys::TAB);
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$budgetCell]));
        // Shift+Tab skips read-only columns backwards and stays at the first editable cell.
        $this->shiftTab();
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$estimateCell]));
        $this->shiftTab();
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$deadlineCell]));
        $this->shiftTab();
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$priorityCell]));
        $this->shiftTab();
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$nameCell]));
        $this->shiftTab();
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$nameCell]));
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('2099-03-16');
        $this->shiftTab();
        $this->browser->waitFor($priorityCell . '[data-grid-editing="true"]');
        self::assertSame('2099-03-16', $this->value($guiDeadline));
        self::assertSame('16/03/2099', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($deadlineCell))->getText());
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        // An invalid date blocks backwards movement too; Escape restores the saved date.
        $this->click($deadlineCell);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('2099-02-30');
        $this->shiftTab();
        $this->browser->wait()->until(fn () => count($this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'))) >= 2);
        $errors = $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'));
        self::assertSame(self::getContainer()->get('translator')->trans('project.invalid.deadline', [], null, $locale), trim($errors[array_key_last($errors)]->getText()));
        self::assertSelectorExists($deadlineCell . '[data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame('16/03/2099', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($deadlineCell))->getText());
        self::assertSame('2099-03-16', $this->value($guiDeadline));

        // Name validation still uses the shared GUI rules.
        $this->click($nameCell);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('x');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.querySelectorAll("[data-testid=terminal-grid-error]").length === 3;'));
        $errors = $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'));
        self::assertSame(self::getContainer()->get('translator')->trans('project.invalid.name', [], null, $locale), trim($errors[2]->getText()));
        self::assertSelectorExists($nameCell . '[data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);

        // Priority accepts only the stored enum values; Escape restores the saved display.
        $this->click($priorityCell);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('urgent');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.querySelectorAll("[data-testid=terminal-grid-error]").length === 4;'));
        $errors = $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'));
        self::assertSame($translator->trans('project.invalid.priority', [], null, $locale), trim($errors[3]->getText()));
        self::assertSelectorExists($priorityCell . '[data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame('HIGH', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());
        self::assertSame('high', $this->value($guiPriority));

        // The budget uses the GUI decimal rule; Escape restores the saved amount.
        $this->click($budgetCell);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('1.001');
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.querySelectorAll("[data-testid=terminal-grid-error]").length === 5;'));
        $errors = $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'));
        self::assertSame($translator->trans('project.invalid.estimatedBudget', [], null, $locale), trim($errors[4]->getText()));
        self::assertSelectorExists($budgetCell . '[data-grid-editing="true"]');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame('2501.50', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($budgetCell))->getText());
        self::assertSame('2501.50', $this->value($guiBudget));
        // Selecting priority again keeps the following Tab and Shift+Tab steps unchanged.
        $this->click($priorityCell);

        // Terminal saves preserve unfinished GUI fields, including date inputs and selects.
        $this->fill($guiName, 'Unsaved GUI name');
        $this->browser->executeScript('document.querySelector(arguments[0]).value = "low";', [$guiPriority]);
        $this->browser->executeScript('document.querySelector(arguments[0]).value = "2099-04-15";', [$guiDeadline]);
        $this->browser->executeScript('const slider = document.querySelector(arguments[0]); slider.value = "10"; slider.dispatchEvent(new Event("input", { bubbles: true }));', [$guiRow . ' [data-testid="project-field-estimatedHours"]']);
        self::assertSame('600', $this->value($guiEstimate));
        $this->browser->executeScript('document.querySelector(arguments[0]).value = "999,99";', [$guiBudget]);
        // Tab returns to the last selected cell (priority). Move back to the project name.
        $input->sendKeys(WebDriverKeys::TAB);
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$priorityCell]));
        $this->shiftTab();
        self::assertTrue($this->browser->executeScript('return document.activeElement.matches(arguments[0]);', [$nameCell]));
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $keyboard->sendKeys('Terminal project');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($priorityCell . '[data-grid-editing="true"]');
        $keyboard->sendKeys('critical');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($deadlineCell . '[data-grid-editing="true"]');
        self::assertSame('CRITICAL', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());
        $keyboard->sendKeys('2099-05-15');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($estimateCell . '[data-grid-editing="true"]');
        $keyboard->sendKeys('1441');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($budgetCell . '[data-grid-editing="true"]');
        // 1441 × 1250.75 / 60 = 30038.845… is rounded to whole cents.
        self::assertSame('30038.85', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($budgetCell))->getText());
        // 1250770.85 / 1250.75 per hour = 60001.0002 minutes, rounded to 60001.
        $keyboard->sendKeys('1250770,85');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.activeElement.matches(arguments[0]) && !document.activeElement.hasAttribute("data-grid-editing");', [$budgetCell]));
        self::assertSame('1250770.85', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($budgetCell))->getText());
        self::assertSame('999,99', $this->value($guiBudget));
        self::assertSame('1000h 1m', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($estimateCell))->getText());
        self::assertSame('Unsaved GUI name', $this->value($guiName));
        self::assertSame('low', $this->value($guiPriority));
        self::assertSame($translator->trans('project.priority.high', [], null, $locale), $this->browser->executeScript('return document.querySelector(arguments[0]).textContent.trim();', [$guiPriorityLabel]));
        self::assertSame('2099-04-15', $this->value($guiDeadline));
        self::assertSame('600', $this->value($guiEstimate));
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertTrue($this->browser->executeScript('return document.activeElement === document.querySelector("[data-terminal--terminal-target=input]");'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        $project = $entityManager->find(Project::class, $this->activeProjectId);
        self::assertSame('Terminal project', $project->getName());
        self::assertSame('2099-05-15', $project->getDeadline()->format('Y-m-d'));
        self::assertSame(\App\Enum\Priority::CRITICAL, $project->getPriority());
        self::assertSame(60001, $project->getEstimatedMinutes());
        self::assertSame('1250770.85', $project->getEstimatedBudget());
        self::assertSame($this->customerId, $project->getClient()->getId());
        self::assertSame('Standard', $project->getRate()->getName());
        self::assertFalse($project->isArchived());
        $this->click('[data-testid="nav-projects"]');
        $this->browser->wait()->until(fn () => $this->value($guiName) === 'Terminal project');
        self::assertSame('2099-05-15', $this->value($guiDeadline));
        self::assertSame('60001', $this->value($guiEstimate));
        self::assertSame('1250770.85', $this->value($guiBudget));
    }

    #[DataProvider('locales')]
    public function testTerminalProjectPriorityDropdown(string $locale): void
    {
        $this->login($locale);
        $terminal = '[data-terminal--terminal-target="input"]';
        $this->fill($terminal, 'p.l');
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::ENTER);
        $row = 'table[data-terminal-grid] tr[data-grid-id="' . $this->activeProjectId . '"]';
        $priorityCell = $row . ' td[data-grid-field="priority"]';
        $deadlineCell = $row . ' td[data-grid-field="deadline"]';
        $listbox = '[data-testid="terminal-grid-options"]';
        $guiPriority = '[data-project-row="' . $this->activeProjectId . '"] [name="priority"]';
        $translator = self::getContainer()->get('translator');
        $keyboard = $this->browser->getWebDriver()->getKeyboard();
        $visibleOptions = fn (): array => $this->browser->executeScript('return [...document.querySelectorAll(arguments[0] + " [role=option]:not([hidden])")].map(option => option.dataset.gridOptionValue);', [$listbox]);
        $highlightedValue = fn (): ?string => $this->browser->executeScript('const id = document.querySelector(arguments[0]).getAttribute("aria-activedescendant"); return id ? document.getElementById(id).dataset.gridOptionValue : null;', [$priorityCell]);
        $this->browser->waitFor($row);
        $this->browser->waitFor($guiPriority);

        // Only Priority has a dropdown; Client stays read-only without options.
        self::assertCount(1, $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector($listbox)));
        self::assertSame(['priority'], $this->browser->executeScript('return [...document.querySelectorAll(arguments[0])].map(cell => cell.dataset.gridField);', [$row . ' td[data-grid-options]']));
        self::assertSame($translator->trans('project.fields.priority', [], null, $locale), $this->browser->executeScript('return document.querySelector(arguments[0]).getAttribute("aria-label");', [$listbox]));
        self::assertSelectorNotExists($listbox . ':not([hidden])');

        // Enter opens the combobox with all enum values and the stored value highlighted.
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::TAB);
        $this->click($priorityCell);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        self::assertSelectorExists($priorityCell . '[data-grid-editing="true"]');
        $this->browser->waitForVisibility($listbox);
        self::assertSame(['low', 'medium', 'high', 'critical'], $visibleOptions());
        self::assertSame('medium', $highlightedValue());
        self::assertSame('combobox', $this->browser->executeScript('return document.querySelector(arguments[0]).getAttribute("role");', [$priorityCell]));
        self::assertSame('true', $this->browser->executeScript('return document.querySelector(arguments[0]).getAttribute("aria-expanded");', [$priorityCell]));
        // The translated label accompanies the value (English labels equal the value and are not repeated).
        self::assertStringContainsStringIgnoringCase($translator->trans('project.priority.high', [], null, $locale), $this->browser->executeScript('return document.querySelector(arguments[0] + " [data-grid-option-value=high]").textContent;', [$listbox]));

        // Keyboard: Arrow Down highlights the next value and Enter saves it.
        $keyboard->sendKeys(WebDriverKeys::ARROW_DOWN);
        self::assertSame('high', $highlightedValue());
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.activeElement.matches(arguments[0]) && !document.activeElement.hasAttribute("data-grid-editing");', [$priorityCell]));
        self::assertSame('HIGH', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());
        self::assertSame('high', $this->value($guiPriority));
        self::assertSelectorNotExists($listbox . ':not([hidden])');
        self::assertFalse($this->browser->executeScript('return document.querySelector(arguments[0]).hasAttribute("role");', [$priorityCell]));

        // Direct typing: the list filters while typing, and Tab saves the typed value.
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitForVisibility($listbox);
        $keyboard->sendKeys('crit');
        self::assertSame(['critical'], $visibleOptions());
        self::assertNull($highlightedValue());
        $keyboard->sendKeys('ical');
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $this->browser->waitFor($deadlineCell . '[data-grid-editing="true"]');
        self::assertSame('CRITICAL', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());
        self::assertSame('critical', $this->value($guiPriority));
        self::assertSelectorNotExists($listbox . ':not([hidden])');
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);

        // Text without a matching option closes the list and is still rejected by the server.
        $this->click($priorityCell);
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitForVisibility($listbox);
        $keyboard->sendKeys('urgent');
        self::assertSelectorNotExists($listbox . ':not([hidden])');
        self::assertSame('false', $this->browser->executeScript('return document.querySelector(arguments[0]).getAttribute("aria-expanded");', [$priorityCell]));
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-testid="terminal-grid-error"]');
        self::assertSame($translator->trans('project.invalid.priority', [], null, $locale), trim($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="terminal-grid-error"]'))->getText()));
        $keyboard->sendKeys(WebDriverKeys::ESCAPE);
        self::assertSame('CRITICAL', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());

        // Mouse: clicking an option saves it and keeps the cell selected.
        $keyboard->sendKeys(WebDriverKeys::ENTER);
        $this->click($listbox . ' [data-grid-option-value="low"]');
        $this->browser->wait()->until(fn () => $this->browser->executeScript('return document.activeElement.matches(arguments[0]) && !document.activeElement.hasAttribute("data-grid-editing");', [$priorityCell]));
        self::assertSame('LOW', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($priorityCell))->getText());
        self::assertSame('low', $this->value($guiPriority));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();
        self::assertSame(\App\Enum\Priority::LOW, $entityManager->find(Project::class, $this->activeProjectId)->getPriority());
    }

    private function shiftTab(): void
    {
        $keyboard = $this->browser->getWebDriver()->getKeyboard();
        $keyboard->pressKey(WebDriverKeys::SHIFT);
        $keyboard->sendKeys(WebDriverKeys::TAB);
        $keyboard->releaseKey(WebDriverKeys::SHIFT);
    }

    private function select(string $selector, string $value): void
    {
        (new WebDriverSelect($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($selector))))->selectByValue($value);
    }

    private function login(string $locale): void
    {
        $this->browser->request('GET', '/' . $locale . '/login');
        $this->browser->submitForm('Login', ['_username' => 'panther@example.test', '_password' => $this->password]);
        $this->browser->waitForInvisibility('#username');
        $this->browser->request('GET', '/' . $locale . '/admin/');
        $this->browser->waitForVisibility('[data-testid="company-name-input"]');
        $this->browser->executeScript('window.pantherPageMarker = "same-document";');
    }

    private function click(string $selector): void
    {
        $this->browser->waitForVisibility($selector);
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($selector))->click();
    }

    private function fill(string $selector, string $value): void
    {
        $element = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($selector));
        $element->clear();
        $element->sendKeys($value);
    }

    private function value(string $selector): string
    {
        return (string) $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($selector))->getAttribute('value');
    }

    private function saved(string $scope, string $locale): void
    {
        $this->browser->waitForElementToContain($scope . ' [data-testid="save-status"][data-state="success"]', $locale === 'da' ? 'Gemt.' : 'Saved.');
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
    }

    private function openClients(): void
    {
        $this->click('[data-testid="nav-clients"]');
        $this->browser->waitForVisibility('[data-testid="clients-panel"]');
    }

    #[DataProvider('locales')]
    public function testCellNavigationAndFullscreen(string $locale): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        for ($clientNumber = 1; $clientNumber <= 26; ++$clientNumber) {
            $entityManager->persist((new Customer())->setName('Dummy ' . $clientNumber)
                ->setContactPerson('Test')->setContactEmail('test@example.test')->setContactPhone('12345678'));
        }
        $entityManager->flush();
        $this->login($locale);
        $this->openClients();
        self::assertCount(25, $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-client-row]')));
        $this->click('[data-testid="clients-next"]');
        $this->browser->waitForVisibility('[data-testid="clients-previous"]');
        self::assertCount(2, $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-client-row]')));
        $terminal = '[data-terminal--terminal-target="input"]';
        $this->fill($terminal, 'grid on');
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('[data-grid-active="true"]');
        $cell = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-grid-active="true"]'));
        $cell->sendKeys(WebDriverKeys::ARROW_RIGHT);
        $this->browser->waitFor('[data-grid-active="true"][name="contactPerson"]');
        self::assertSame('contactPerson', $this->browser->executeScript('return document.querySelector("[data-grid-active=true]").name;'));
        $this->fill($terminal, 'grid off');
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::ENTER);
        self::assertSame(0, $this->browser->executeScript('return document.querySelectorAll("[data-grid-cell]").length;'));
        // Keep size controls reachable above long output in a short viewport.
        $this->browser->manage()->window()->setSize(new \Facebook\WebDriver\WebDriverDimension(1100, 600));
        $this->fill($terminal, 'c.l');
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('table[data-terminal-grid]');
        $this->fill($terminal, 'terminal fullscreen');
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('.terminal-fullscreen');
        $toggle = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="terminal-fullscreen-toggle"]'));
        self::assertSame($locale === 'da' ? 'Gør terminalen mindre' : 'Restore terminal size', $toggle->getAttribute('aria-label'));
        self::assertTrue($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-terminal-close-icon]'))->isDisplayed());
        self::assertFalse($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-terminal-expand-icon]'))->isDisplayed());
        self::assertTrue($this->browser->executeScript('const button = document.querySelector("[data-testid=terminal-fullscreen-toggle]"); const bounds = button.getBoundingClientRect(); return bounds.top >= 0 && bounds.top < 20 && bounds.bottom <= window.innerHeight && bounds.right <= window.innerWidth && bounds.right > window.innerWidth - 30 && button.contains(document.elementFromPoint(bounds.left + bounds.width / 2, bounds.top + bounds.height / 2));'));

        self::assertTrue($this->browser->executeScript('const terminal = document.querySelector(".terminal-fullscreen"); return Math.abs(terminal.firstElementChild.getBoundingClientRect().height - window.innerHeight) < 3;'));
        // The focus/leave tiles are hidden so the output uses the full width.
        self::assertTrue($this->browser->executeScript('const terminal = document.querySelector(".terminal-fullscreen"); return [...terminal.querySelectorAll("[data-terminal-tile]")].every(tile => tile.offsetWidth === 0) && Math.abs(terminal.querySelector("[data-terminal-main]").getBoundingClientRect().width - terminal.getBoundingClientRect().width) < 3;'));
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::ESCAPE);
        self::assertTrue($this->browser->executeScript('return !document.activeElement.matches("[data-terminal--terminal-target=input]") && !!document.querySelector(".terminal-fullscreen");'));
        $this->click('[data-testid="terminal-fullscreen-toggle"]');
        self::assertSame('false', $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="terminal-fullscreen-toggle"]'))->getAttribute('aria-pressed'));
        self::assertSame($locale === 'da' ? 'Udvid terminalen' : 'Expand terminal', $toggle->getAttribute('aria-label'));
        self::assertTrue($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-terminal-expand-icon]'))->isDisplayed());
        self::assertSelectorExists('table[data-terminal-grid]');
        // Enter also activates the expand control using the keyboard.
        $toggle->sendKeys(WebDriverKeys::ENTER);
        $this->browser->waitFor('.terminal-fullscreen');
        $this->fill($terminal, 'terminal restore');
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($terminal))->sendKeys(WebDriverKeys::ENTER);
        self::assertSame(0, $this->browser->executeScript('return document.querySelectorAll(".terminal-fullscreen").length;'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
    }

    #[DataProvider('locales')]
    public function testCompanyNameLogoAndDashboardNavigation(string $locale): void
    {
        $this->login($locale);
        $this->fill('[data-testid="company-name-input"]', 'Updated company');
        $this->click('[data-testid="company-name-save"]');
        $this->saved('[data-testid="company-name-editor"]', $locale);
        self::assertSelectorTextContains('[data-testid="company-brand-name"]', 'Updated company');

        $file = dirname($_SERVER['PANTHER_TEST_DATABASE']) . '/logo.png';
        $image = imagecreatetruecolor(32, 32);
        imagepng($image, $file);
        $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="company-logo-input"]'))->sendKeys($file);
        $this->click('[data-testid="company-logo-save"]');
        $this->saved('[data-testid="company-logo-editor"]', $locale);
        $preview = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="company-logo-preview"]'))->getAttribute('src');
        self::assertStringContainsString('/uploads/company/', $preview);
        self::assertSame($preview, $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="company-brand-logo"]'))->getAttribute('src'));
        $this->browser->wait()->until(fn () => $this->browser->executeScript('const image = document.querySelector("[data-testid=company-brand-logo]"); return image.complete && image.naturalWidth > 0;'));

        $this->openClients();
        $this->click('[data-testid="nav-dashboard"]');
        $this->browser->waitForVisibility('[data-testid="company-name-input"]');
        self::assertSame('Updated company', $this->value('[data-testid="company-name-input"]'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
        self::assertSelectorExists('[data-testid="nav-dashboard"][aria-current="page"]');
    }

    #[DataProvider('locales')]
    public function testCurrencyAndRateCrud(string $locale): void
    {
        $this->login($locale);
        (new WebDriverSelect($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="company-currency-region"]'))))->selectByValue('north_america');
        $this->browser->waitFor('[data-testid="company-currency"] option[value="USD"]');
        self::assertSelectorNotExists('[data-testid="company-currency"] option[value="EUR"]');
        self::assertSelectorNotExists('[data-testid="company-currency"] option[value="USN"]');
        (new WebDriverSelect($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="company-currency"]'))))->selectByValue('USD');
        $this->click('[data-testid="company-currency-save"]');
        $this->saved('[data-testid="company-rates"]', $locale);
        self::assertSame('USD', $this->value('[data-testid="company-currency"]'));
        self::assertSame('1250.75', $this->value('[data-rate-id="1"] [data-testid="rate-value"]'));

        // The standard rate is used by a current project: a new hourly rate asks first and saves nothing when dismissed.
        $translator = self::getContainer()->get('translator');
        $standardRow = '[data-testid="company-rate-row"][data-rate-id="1"]';
        $this->fill($standardRow . ' [data-testid="rate-value"]', '1000,50');
        $this->click($standardRow . ' [data-testid="rate-save"]');
        $this->browser->wait()->until(WebDriverExpectedCondition::alertIsPresent());
        $alert = $this->browser->getWebDriver()->switchTo()->alert();
        self::assertSame($translator->trans('company.rates.confirm_project_budgets', ['%count%' => 1], null, $locale), $alert->getText());
        $alert->dismiss();
        $this->browser->waitForVisibility('[data-testid="company-rates"] [data-testid="save-status"][data-state="error"]');
        self::assertSelectorTextContains('[data-testid="company-rates"] [data-testid="save-status"]', $translator->trans('company.rates.not_saved', [], null, $locale));
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertSame('1250.75', $entityManager->find(Rate::class, 1)->getValue());
        self::assertNull($entityManager->find(Project::class, $this->activeProjectId)->getEstimatedBudget());
        // Accepting saves the rate and recalculates the project budget from its 90 minutes.
        $this->click($standardRow . ' [data-testid="rate-save"]');
        $this->browser->wait()->until(WebDriverExpectedCondition::alertIsPresent());
        $this->browser->getWebDriver()->switchTo()->alert()->accept();
        $this->browser->waitFor($standardRow . ' input[value="1000.50"]');
        $entityManager->clear();
        self::assertSame(0, bccomp('1000.50', $entityManager->find(Rate::class, 1)->getValue(), 2));
        $project = $entityManager->find(Project::class, $this->activeProjectId);
        self::assertSame(90, $project->getEstimatedMinutes());
        // 90 × 1000.50 / 60
        self::assertSame('1500.75', $project->getEstimatedBudget());

        self::assertSame('DKK', $this->value('[data-rate-id="1"] [data-testid="rate-currency"]'));
        self::assertSame('USD', $this->value('[data-testid="company-rate-new"] [data-testid="rate-currency"]'));
        (new WebDriverSelect($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('[data-testid="company-rate-new"] [data-testid="rate-currency"]'))))->selectByValue('EUR');
        $this->fill('[data-testid="company-rate-new"] [data-testid="rate-name"]', 'Browser rate');
        $this->fill('[data-testid="company-rate-new"] [data-testid="rate-value"]', '350.50');
        $this->click('[data-testid="company-rate-new"] [data-testid="rate-save"]');
        $this->browser->waitFor('input[value="Browser rate"]');
        $this->saved('[data-testid="company-rates"]', $locale);
        $rateId = $this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector('input[value="Browser rate"]'))->findElement(WebDriverBy::xpath('ancestor::tr'))->getAttribute('data-rate-id');
        $row = '[data-testid="company-rate-row"][data-rate-id="' . $rateId . '"]';
        self::assertSame('EUR', $this->value($row . ' [data-testid="rate-currency"]'));
        $this->fill($row . ' [data-testid="rate-value"]', '0.001');
        $this->click($row . ' [data-testid="rate-save"]');
        $this->browser->waitForVisibility('[data-testid="company-rates"] [data-testid="save-status"][data-state="error"]');
        self::assertSame('0.001', $this->value($row . ' [data-testid="rate-value"]'));
        $this->fill($row . ' [data-testid="rate-value"]', '425,75');
        $this->click($row . ' [data-testid="rate-save"]');
        $this->browser->waitFor($row . ' input[value="425.75"]');
        self::assertSame('EUR', $this->value($row . ' [data-testid="rate-currency"]'));
        // Read persisted values through panel navigation without a document reload.
        $this->click('[data-testid="nav-clients"]');
        $this->browser->waitFor('[data-testid="clients-panel"]');
        $this->click('[data-testid="nav-dashboard"]');
        $this->browser->waitFor($row);
        self::assertSame('425.75', $this->value($row . ' [data-testid="rate-value"]'));
        self::assertSame('EUR', $this->value($row . ' [data-testid="rate-currency"]'));
        // Currency edits on unused rates are explicit and do not convert the amount.
        (new WebDriverSelect($this->browser->getWebDriver()->findElement(WebDriverBy::cssSelector($row . ' [data-testid="rate-currency"]'))))->selectByValue('USD');
        $this->click($row . ' [data-testid="rate-save"]');
        $this->saved('[data-testid="company-rates"]', $locale);
        self::assertSame('USD', $this->value($row . ' [data-testid="rate-currency"]'));
        self::assertSame('425.75', $this->value($row . ' [data-testid="rate-value"]'));

        $this->click($row . ' [data-testid="rate-delete"]');
        $this->browser->getWebDriver()->switchTo()->alert()->accept();
        $this->browser->waitForInvisibility($row);
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));
    }

    #[DataProvider('locales')]
    public function testInlineClientsAndProjectModal(string $locale): void
    {
        $this->login($locale);
        $this->openClients();
        $row = '[data-client-row="' . $this->customerId . '"]';
        $this->fill($row . ' [data-testid="client-field-contactPerson"]', 'Updated contact');
        $this->click($row . ' [data-testid="client-save"]');
        $this->saved($row, $locale);
        self::assertSame('Updated contact', $this->value($row . ' [data-testid="client-field-contactPerson"]'));
        $this->fill($row . ' [data-testid="client-field-contactPhone"]', 'invalid');
        $this->click($row . ' [data-testid="client-save"]');
        $this->browser->waitForVisibility($row . ' [data-testid="save-status"][data-state="error"]');
        self::assertSame('invalid', $this->value($row . ' [data-testid="client-field-contactPhone"]'));

        $this->click('[data-testid="client-create"]');
        $this->click('[data-testid="client-create"]');
        self::assertCount(1, $this->browser->getWebDriver()->findElements(WebDriverBy::cssSelector('[data-client-row="new"]')));
        $draft = '[data-client-row="new"]';
        foreach (['name' => 'ZZZ Panther client', 'contactPerson' => 'Bob', 'contactEmail' => 'bob@example.test', 'contactPhone' => '+45 87 65 43 21', 'adress' => 'New street 1', 'postalCode' => '0123', 'city' => 'Aarhus', 'country' => 'Danmark'] as $field => $value) {
            $this->fill($draft . ' [data-testid="client-field-' . $field . '"]', $value);
        }
        $this->click($draft . ' [data-testid="client-save"]');
        $this->browser->waitForInvisibility($draft);
        self::assertSame('ZZZ Panther client', $this->value('[data-testid="client-rows"] > tr:first-child input[name="name"]'));
        self::assertSame('same-document', $this->browser->executeScript('return window.pantherPageMarker;'));

        $this->click($row . ' [data-testid="client-projects-open"]');
        $dialog = $row . ' [data-testid="client-projects-dialog"][open]';
        $this->browser->waitForVisibility($dialog);
        self::assertSelectorTextContains($dialog . ' [data-testid="client-projects-active"]', 'Active website');
        self::assertSelectorTextContains($dialog . ' [data-testid="client-projects-inactive"]', 'Archived website');
        self::assertSelectorNotExists($dialog . ' [data-testid="client-projects-active"] [data-project-id="' . $this->inactiveProjectId . '"]');
        $this->click($dialog . ' [data-testid="client-projects-close"]');
        $this->browser->waitForInvisibility($row . ' [data-testid="client-projects-dialog"]');
        $this->click($row . ' [data-testid="client-projects-open"]');
        $this->browser->getWebDriver()->getKeyboard()->pressKey(WebDriverKeys::ESCAPE);
        $this->browser->waitForInvisibility($row . ' [data-testid="client-projects-dialog"]');

        // Reload from the server to verify persistence and rejection of the invalid phone.
        $this->click('[data-testid="nav-dashboard"]');
        $this->browser->waitForVisibility('[data-testid="company-name-input"]');
        $this->openClients();
        self::assertSame('Updated contact', $this->value($row . ' [data-testid="client-field-contactPerson"]'));
        self::assertSame('+45 12 34 56 78', $this->value($row . ' [data-testid="client-field-contactPhone"]'));
        self::assertSelectorExists('input[value="ZZZ Panther client"]');
        $this->click('[data-testid="client-create"]');
        $this->click($draft . ' [data-testid="client-cancel"]');
        $this->browser->waitForInvisibility($draft);
    }
}
