<?php

declare(strict_types=1);

namespace App\Service\Admin;

/**
 * A new hourly rate would recalculate the budgets of current projects. GUI and terminal
 * callers must ask the user and repeat the save with explicit confirmation.
 */
final class RateChangeNeedsConfirmation extends \InvalidArgumentException
{
    public function __construct(public readonly int $affectedProjectCount)
    {
        parent::__construct('company.rates.confirm_project_budgets');
    }
}
