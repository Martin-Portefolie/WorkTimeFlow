<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Rate;

/**
 * Keeps a project's estimated minutes, estimated budget and hourly rate consistent.
 * Minutes are the stored source of truth; the budget is always recalculated from them.
 * Money stays in decimal strings (bcmath), so no amount passes through floating point.
 */
final class ProjectEstimateCalculator
{
    private const MAX_MINUTES = '2147483647';
    private const MAX_BUDGET = '9999999999999.99';

    /**
     * Returns [minutes, budget] after linking them through the rate. When the budget is the
     * edited value, the minutes are derived from it first and the budget follows the minutes.
     *
     * @return array{?int, ?string}
     */
    public function link(?int $minutes, ?string $budget, ?Rate $rate, bool $budgetIsEdited): array
    {
        $hourlyRate = $rate?->getValue();
        if ($budgetIsEdited) {
            // Clearing the budget clears the estimate it was derived from.
            $minutes = $budget === null ? null : $this->minutesForBudget($budget, $hourlyRate, $minutes);
        }

        return [$minutes, $this->budgetForMinutes($minutes, $hourlyRate)];
    }

    // Hourly rate × minutes / 60, rounded half up to whole cents.
    // Without a rate (null) no budget can be derived; a zero rate gives a zero budget.
    public function budgetForMinutes(?int $minutes, ?string $hourlyRate): ?string
    {
        if ($minutes === null || $hourlyRate === null) return null;

        $exactBudget = bcdiv(bcmul($hourlyRate, (string) $minutes, 2), '60', 6);
        $budget = bcadd($exactBudget, '0.005', 2);
        if (bccomp($budget, self::MAX_BUDGET, 2) > 0) {
            throw new \InvalidArgumentException('project.invalid.budget_too_large');
        }

        return $budget;
    }

    // Budget × 60 / hourly rate, rounded to the nearest whole minute. A positive budget
    // cannot be turned into time without a positive rate; zero keeps the current estimate.
    private function minutesForBudget(string $budget, ?string $hourlyRate, ?int $currentMinutes): ?int
    {
        if ($hourlyRate === null || bccomp($hourlyRate, '0', 2) === 0) {
            if (bccomp($budget, '0', 2) > 0) {
                throw new \InvalidArgumentException($hourlyRate === null ? 'project.invalid.budget_without_rate' : 'project.invalid.budget_with_zero_rate');
            }

            return $currentMinutes;
        }

        $exactMinutes = bcdiv(bcmul($budget, '60', 2), $hourlyRate, 12);
        $minutes = bcadd($exactMinutes, '0.5', 0);
        if (bccomp($minutes, self::MAX_MINUTES, 0) > 0) {
            throw new \InvalidArgumentException('project.invalid.budget_too_large');
        }

        return (int) $minutes;
    }
}
