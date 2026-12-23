<?php

namespace App\Service\Admin;

use App\Entity\Company;
use App\Entity\Project;
use App\Entity\Rate;
use App\Repository\CompanyRepository;
use App\Repository\ProjectRepository;
use App\Repository\RateRepository;
use App\Service\CurrencyCatalog;
use App\Service\DecimalAmount;
use App\Service\ProjectEstimateCalculator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CompanyAdminService
{
    public function __construct(
        private readonly CompanyRepository $companies,
        private readonly RateRepository $rates,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        private readonly CurrencyCatalog $currencies,
        private readonly DecimalAmount $decimalAmount,
        private readonly ProjectRepository $projects,
        private readonly ProjectEstimateCalculator $estimateCalculator,
    ) {
    }

    public function getCompany(): ?Company
    {
        return $this->companies->findCurrent();
    }

    public function updateCurrency(string $currency, ?string $region = null): Company
    {
        if (!$this->currencies->contains($currency, $region)) {
            throw new \InvalidArgumentException('company.currency_invalid');
        }
        $company = $this->getCompany();
        if (!$company) {
            throw new \InvalidArgumentException('company.rates.company_required');
        }
        $company->setCurrency($currency);
        $this->entityManager->flush();
        return $company;
    }

    public function uploadLogo(UploadedFile $file): Company
    {
        $errors = $this->validator->validate($file, new Image(
            maxSize: '2M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
        ));
        if (count($errors)) {
            throw new \InvalidArgumentException((string) $errors[0]->getMessage());
        }

        $company = $this->getCompany();
        if (!$company) {
            throw new \InvalidArgumentException('Save the company name before uploading a logo.');
        }

        $directory = $this->projectDir . '/public/uploads/company';
        $filename = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
        $oldLogo = $company->getLogo();
        $file->move($directory, $filename);
        $company->setLogo('uploads/company/' . $filename);
        try {
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            $company->setLogo($oldLogo);
            unlink($directory . '/' . $filename);
            throw $exception;
        }

        // Only delete uploads managed here, after the new logo has been saved.
        if ($oldLogo && preg_match('#^uploads/company/[a-f0-9]{32}\.(png|jpe?g|webp)$#', $oldLogo)) {
            $oldPath = $this->projectDir . '/public/' . $oldLogo;
            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }

        return $company;
    }

    public function updateName(string $name): Company
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Company name is required.');
        }

        $company = $this->getCompany() ?? (new Company());
        $company->setName($name);
        $this->entityManager->persist($company);
        $this->entityManager->flush();

        return $company;
    }

    /** @return Rate[] */
    public function getRates(): array
    {
        $company = $this->getCompany();
        return $company ? $this->rates->findBy(['company' => $company], ['name' => 'ASC', 'id' => 'ASC']) : [];
    }

    public function createRate(string $name, string $value, ?string $currency = null): Rate
    {
        $company = $this->getCompany();
        if (!$company) {
            throw new \InvalidArgumentException('company.rates.company_required');
        }

        [$name, $value] = $this->validateRate($name, $value);
        $currency = $this->validateRateCurrency($currency ?? $company->getCurrency());

        $rate = (new Rate())->setName($name)->setValue($value)->setCurrency($currency);
        $rate->setCompany($company);
        $this->entityManager->persist($rate);
        $this->entityManager->flush();

        return $rate;
    }

    public function deleteRate(int $id): void
    {
        $rate = $this->rates->find($id);
        if (!$rate || $rate->getCompany() !== $this->getCompany()) {
            throw new \InvalidArgumentException('company.rates.not_found');
        }

        if ($this->rates->isUsedByProject($rate)) {
            throw new \InvalidArgumentException('company.rates.in_use');
        }

        $this->entityManager->remove($rate);
        $this->entityManager->flush();
    }

    public function updateRate(int $id, string $name, string $value, ?string $currency = null, bool $projectBudgetsConfirmed = false): Rate
    {
        $rate = $this->rates->find($id);
        if (!$rate || $rate->getCompany() !== $this->getCompany()) {
            throw new \InvalidArgumentException('company.rates.not_found');
        }

        [$name, $value] = $this->validateRate($name, $value);

        $currency = $this->validateRateCurrency($currency ?? $rate->getCurrency() ?? '');
        if ($currency !== $rate->getCurrency() && $this->rates->isUsedByProject($rate)) {
            throw new \InvalidArgumentException('company.rates.currency_in_use');
        }

        $valueChanged = bccomp($value, (string) $rate->getValue(), 2) !== 0;
        $affectedProjects = $valueChanged ? $this->projects->findActiveByRate($rate) : [];
        if ($affectedProjects !== [] && !$projectBudgetsConfirmed) {
            throw new RateChangeNeedsConfirmation(count($affectedProjects));
        }

        // The stored minutes stay; budgets are calculated before anything changes, so an overflow saves nothing.
        $recalculatedBudgets = array_map(
            fn (Project $project) => $this->estimateCalculator->budgetForMinutes($project->getEstimatedMinutes(), $value),
            $affectedProjects,
        );
        $rate->setName($name)->setValue($value)->setCurrency($currency);
        foreach ($affectedProjects as $index => $project) {
            $project->setEstimatedBudget($recalculatedBudgets[$index]);
        }
        $this->entityManager->flush();

        return $rate;
    }
    /** @return array{string, string} */
    private function validateRate(string $name, string $value): array
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 255) {
            throw new \InvalidArgumentException('company.rates.invalid_name');
        }
        return [$name, $this->decimalAmount->normalize($value)];
    }

    private function validateRateCurrency(string $currency): string
    {
        $currency = strtoupper(trim($currency));
        if (!$this->currencies->contains($currency)) {
            throw new \InvalidArgumentException('company.rates.invalid_currency');
        }

        return $currency;
    }
}
