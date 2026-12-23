<?php
namespace App\Tests\Service;

use App\Entity\Company;
use App\Repository\CompanyRepository;
use App\Repository\RateRepository;
use App\Service\Terminal\Admin\CompanyTerminalService;
use App\Service\Terminal\TerminalStateService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class CompanyTerminalServiceTest extends TestCase
{
    private function terminalService(CompanyRepository $companies, RateRepository $rates, EntityManagerInterface $entityManager,
        TerminalStateService $state, Security $security): CompanyTerminalService
    {
        $service = new \App\Service\Admin\CompanyAdminService($companies, $rates, $entityManager,
            $this->createStub(\Symfony\Component\Validator\Validator\ValidatorInterface::class),
            dirname(__DIR__, 2), new \App\Service\CurrencyCatalog(dirname(__DIR__, 2)), new \App\Service\DecimalAmount(),
            $this->createStub(\App\Repository\ProjectRepository::class), new \App\Service\ProjectEstimateCalculator());
        $translator = new \Symfony\Component\Translation\Translator('en');
        return new CompanyTerminalService($companies, $rates, $entityManager, $state, $security, $service, $translator);
    }

    public static function names(): iterable
    {
        yield [['--name=hest', 'test'], 'hest test'];
        yield [['--name="hest', 'test"'], 'hest test'];
        yield [['--name=hest'], 'hest'];
        yield [['--name=<script>'], '<script>'];
    }

    #[DataProvider('names')]
    public function testFlagSavesEntireName(array $tokens, string $expected): void
    {
        $company = new Company();
        $companies = $this->createStub(CompanyRepository::class);
        $companies->method('findBy')->willReturn([$company]);
        $companies->method('findCurrent')->willReturn($company);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $service = $this->terminalService($companies, $this->createStub(RateRepository::class), $entityManager,
            new TerminalStateService(new ArrayAdapter()), $this->createStub(Security::class));
        $response = $service->companySetNameCommand($tokens);
        self::assertTrue($response['success']);
        self::assertSame($expected, $company->getName());
        self::assertSame($expected, $response['companyName']);
        self::assertStringNotContainsString('<script>', $response['output']);
    }

    public function testRateFlagsPersistRate(): void
    {
        $company = new Company();
        $companies = $this->createStub(CompanyRepository::class);
        $companies->method('findBy')->willReturn([$company]);
        $companies->method('findCurrent')->willReturn($company);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::callback(
            static fn ($rate) => $rate instanceof \App\Entity\Rate
                && $rate->getName() === 'gg' && $rate->getValue() === '11.00'
                && $rate->getCompany() === $company
        ));
        $entityManager->expects(self::once())->method('flush');
        $service = $this->terminalService($companies, $this->createStub(RateRepository::class), $entityManager,
            new TerminalStateService(new ArrayAdapter()), $this->createStub(Security::class));
        $response = $service->ratesAddCommand(['--name=gg', '--value=11', '--currency=EUR']);
        self::assertTrue($response['success']);
        self::assertSame('11.00', $response['vars']['value']);
        self::assertSame('EUR', $response['vars']['currency']);
        self::assertTrue($response['ratesChanged']);
    }

    public function testInvalidRateFlagsDoNotWrite(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $service = $this->terminalService($this->createStub(CompanyRepository::class), $this->createStub(RateRepository::class), $entityManager,
            new TerminalStateService(new ArrayAdapter()), $this->createStub(Security::class));
        foreach ([['--name=gg'], ['--name=gg', '--value=-1'], ['--name=gg', '--value=0.001']] as $tokens) {
            self::assertFalse($service->ratesAddCommand($tokens)['success']);
        }
    }

    public function testEmptyNameDoesNotWrite(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $service = $this->terminalService($this->createStub(CompanyRepository::class), $this->createStub(RateRepository::class), $entityManager,
            new TerminalStateService(new ArrayAdapter()), $this->createStub(Security::class));
        $response = $service->companySetNameCommand(['--name=']);
        self::assertFalse($response['success']);
        self::assertArrayNotHasKey('companyName', $response);
    }

    public function testInvalidUpdateLeavesAllFieldsUntouched(): void
    {
        $company = new Company();
        $rate = (new \App\Entity\Rate())->setCompany($company)->setCurrency('EUR')->setName('Original')->setValue('10.00');
        $companies = $this->createStub(CompanyRepository::class);
        $companies->method('findCurrent')->willReturn($company);
        $rates = $this->createStub(RateRepository::class);
        $rates->method('find')->willReturn($rate);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $service = $this->terminalService($companies, $rates, $entityManager,
            new TerminalStateService(new ArrayAdapter()), $this->createStub(Security::class));
        foreach ([['1', '--name=Changed', '--value=0.001'], ['1', '--name=Changed', '--currency=INVALID'], ['1', '--currency']] as $tokens) {
            self::assertFalse($service->ratesUpdateCommand($tokens)['success']);
            self::assertSame('Original', $rate->getName());
            self::assertSame('10.00', $rate->getValue());
            self::assertSame('EUR', $rate->getCurrency());
        }
    }

    public function testCannotUpdateOrDeleteOtherCompanyRate(): void
    {
        $rate = (new \App\Entity\Rate())->setCompany(new Company())->setName('Other')->setValue('10.00');
        $companies = $this->createStub(CompanyRepository::class);
        $companies->method('findCurrent')->willReturn(new Company());
        $rates = $this->createStub(RateRepository::class);
        $rates->method('find')->willReturn($rate);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $entityManager->expects(self::never())->method('remove');
        $service = $this->terminalService($companies, $rates, $entityManager,
            new TerminalStateService(new ArrayAdapter()), $this->createStub(Security::class));
        self::assertFalse($service->ratesUpdateCommand(['1', '--name=Changed'])['success']);
        self::assertFalse($service->ratesDeleteCommand(['1'])['success']);
        self::assertSame('Other', $rate->getName());
    }

    public function testWizardAcceptsCurrencyAfterNameAndValue(): void
    {
        $company = new Company();
        $companies = $this->createStub(CompanyRepository::class);
        $companies->method('findCurrent')->willReturn($company);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist');
        $entityManager->expects(self::once())->method('flush');
        $service = $this->terminalService($companies, $this->createStub(RateRepository::class), $entityManager,
            new TerminalStateService(new ArrayAdapter()), $this->createStub(Security::class));
        self::assertTrue($service->ratesAddCommand([])['await']);
        self::assertTrue($service->handleInteractive('Developer')['await']);
        self::assertTrue($service->handleInteractive('125,50')['await']);
        $response = $service->handleInteractive('EUR');
        self::assertTrue($response['success']);
        self::assertSame('EUR', $response['vars']['currency']);
        self::assertSame('125.50', $response['vars']['value']);
    }
}
