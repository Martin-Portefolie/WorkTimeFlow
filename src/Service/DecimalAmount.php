<?php

declare(strict_types=1);

namespace App\Service;

/** Decimal strings at the boundary; never convert money through floating point. */
final class DecimalAmount
{
    public function normalize(string $value, int $integerDigits = 8): string
    {
        $value = str_replace(',', '.', trim($value));
        if (!preg_match('/^[0-9]{1,' . $integerDigits . '}(?:\.[0-9]{1,2})?$/D', $value)) {
            throw new \InvalidArgumentException('company.rates.invalid_value');
        }

        return bcadd($value, '0', 2);
    }
}
