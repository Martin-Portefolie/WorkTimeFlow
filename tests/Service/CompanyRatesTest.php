<?php

namespace App\Tests\Service;

use App\Entity\Company;
use App\Entity\Rate;
use App\Repository\CompanyRepository;
use App\Repository\RateRepository;
use App\Service\Admin\CompanyAdminService;
use App\Service\CurrencyCatalog;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CompanyRatesTest extends TestCase
{
    private function service(EntityManagerInterface $entityManager, Company $company, ?Rate $rate = null, bool $inUse = false): CompanyAdminService
    {
        $companies = $this->createStub(CompanyRepository::class);
        $companies->method('find')->willReturn($company);
        $rates = $this->createStub(RateRepository::class);
        $rates->method('find')->willReturn($rate);
        $rates->method('isUsedByProject')->willReturn($inUse);
        return new CompanyAdminService($companies, $rates, $entityManager, $this->createStub(ValidatorInterface::class), sys_get_temp_dir(), new CurrencyCatalog(dirname(__DIR__, 2)), new \App\Service\DecimalAmount());
    }

    public function testCurrencyChangeDoesNotConvertRates(): void
    {
        $company = new Company();
        self::assertSame('DKK', $company->getCurrency());
        $rate = (new Rate())->setCurrency('DKK')->setName('Normal')->setValue('1250.75');
        $company->addRate($rate);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(5))->method('flush');
        $service = $this->service($entityManager, $company);
        foreach (['EUR', 'USD', 'JPY', 'CAD', 'SEK'] as $currency) {
            $service->updateCurrency($currency);
            self::assertSame($currency, $company->getCurrency());
            self::assertSame('1250.75', $rate->getValue());
            self::assertSame('DKK', $rate->getCurrency());
        }
    }

    public function testInvalidCurrencyIsNotSaved(): void
    {
        $company = new Company();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        try {
            $this->service($entityManager, $company)->updateCurrency('INVALID');
            self::fail('Invalid currency accepted');
        } catch (\InvalidArgumentException) {
            self::assertSame('DKK', $company->getCurrency());
        }
    }

    public function testCurrencyFromAnotherRegionIsNotSaved(): void
    {
        $company = new Company();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        try {
            $this->service($entityManager, $company)->updateCurrency('JPY', 'europe');
            self::fail('Currency from another region accepted');
        } catch (\InvalidArgumentException) {
            self::assertSame('DKK', $company->getCurrency());
        }
    }

    public function testFundCodeCannotBeSavedAsCompanyCurrency(): void
    {
        $company = new Company();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        try {
            $this->service($entityManager, $company)->updateCurrency('USN', 'north_america');
            self::fail('Fund code accepted');
        } catch (\InvalidArgumentException) {
            self::assertSame('DKK', $company->getCurrency());
        }
    }

    public function testCreatePreservesDecimalValueAndAssignsCompany(): void
    {
        $company = new Company();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(Rate::class));
        $entityManager->expects(self::once())->method('flush');
        $rate = $this->service($entityManager, $company)->createRate(' Normal ', '99999999,99');
        self::assertSame('Normal', $rate->getName());
        self::assertSame('99999999.99', $rate->getValue());
        self::assertSame($company, $rate->getCompany());
        self::assertSame('DKK', $rate->getCurrency());
    }

    public function testIndependentCurrenciesAndDefaultForNewRates(): void
    {
        $company = (new Company())->setCurrency('USD');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::exactly(3))->method('persist');
        $entityManager->expects(self::exactly(3))->method('flush');
        $service = $this->service($entityManager, $company);
        self::assertSame('DKK', $service->createRate('Lawyer', '1200', 'DKK')->getCurrency());
        self::assertSame('EUR', $service->createRate('Developer', '100', ' eur ')->getCurrency());
        self::assertSame('USD', $service->createRate('Cleaning', '20')->getCurrency());
    }

    public function testUpdateWithoutCurrencyPreservesRateCurrency(): void
    {
        $company = (new Company())->setCurrency('USD');
        $rate = (new Rate())->setCompany($company)->setCurrency('EUR')->setName('Developer')->setValue('100.00');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $this->service($entityManager, $company, $rate)->updateRate(1, 'Developer', '101.25');
        self::assertSame('EUR', $rate->getCurrency());
        self::assertSame('101.25', $rate->getValue());
    }

    public function testInvalidCurrencyDoesNotMutateAnyRateFields(): void
    {
        $company = new Company();
        $rate = (new Rate())->setCompany($company)->setCurrency('EUR')->setName('Original')->setValue('10.00');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        foreach (['INVALID', '', 'USN'] as $currency) {
            try {
                $this->service($entityManager, $company, $rate)->updateRate(1, 'Changed', '20', $currency);
                self::fail('Invalid currency accepted');
            } catch (\InvalidArgumentException $exception) {
                self::assertSame('company.rates.invalid_currency', $exception->getMessage());
                self::assertSame('Original', $rate->getName());
                self::assertSame('10.00', $rate->getValue());
                self::assertSame('EUR', $rate->getCurrency());
            }
        }
    }

    public function testUsedRateCannotChangeCurrency(): void
    {
        $company = new Company();
        $rate = (new Rate())->setCompany($company)->setCurrency('EUR')->setName('Original')->setValue('10.00');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        try {
            $this->service($entityManager, $company, $rate, true)->updateRate(1, 'Changed', '20', 'USD');
            self::fail('Currency of an in-use rate changed');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('company.rates.currency_in_use', $exception->getMessage());
            self::assertSame('EUR', $rate->getCurrency());
            self::assertSame('Original', $rate->getName());
            self::assertSame('10.00', $rate->getValue());
        }
    }

    public function testUpdateAllowsZero(): void
    {
        $company = new Company();
        $rate = (new Rate())->setCurrency('DKK')->setCompany($company)->setName('Old')->setValue('50.00');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $this->service($entityManager, $company, $rate)->updateRate(1, 'Free', '0');
        self::assertSame('Free', $rate->getName());
        self::assertSame('0.00', $rate->getValue());
    }

    public static function invalidRates(): iterable
    {
        yield ['', '1'];
        yield [str_repeat('x', 256), '1'];
        yield ['Rate', '-1'];
        yield ['Rate', '1e2'];
        yield ['Rate', '1.234'];
        yield ['Rate', '100000000'];
        yield ['Rate', ''];
    }

    #[DataProvider('invalidRates')]
    public function testInvalidUpdateDoesNotMutateOrFlush(string $name, string $value): void
    {
        $company = new Company();
        $rate = (new Rate())->setCurrency('DKK')->setCompany($company)->setName('Original')->setValue('10.00');
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        try {
            $this->service($entityManager, $company, $rate)->updateRate(1, $name, $value);
            self::fail('Invalid rate accepted');
        } catch (\InvalidArgumentException) {
            self::assertSame('Original', $rate->getName());
            self::assertSame('10.00', $rate->getValue());
        }
    }

    public function testCannotDeleteUsedRate(): void
    {
        $company = new Company();
        $rate = (new Rate())->setCurrency('DKK')->setCompany($company);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('remove');
        $entityManager->expects(self::never())->method('flush');
        $this->expectExceptionMessage('company.rates.in_use');
        $this->service($entityManager, $company, $rate, true)->deleteRate(1);
    }

    public function testDeleteUnusedRate(): void
    {
        $company = new Company();
        $rate = (new Rate())->setCurrency('DKK')->setCompany($company);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('remove')->with($rate);
        $entityManager->expects(self::once())->method('flush');
        $this->service($entityManager, $company, $rate)->deleteRate(1);
    }

    public function testCannotDeleteAnotherCompanyRate(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('remove');
        $this->expectExceptionMessage('company.rates.not_found');
        $this->service($entityManager, new Company(), (new Rate())->setCurrency('DKK')->setCompany(new Company()))->deleteRate(1);
    }
}
