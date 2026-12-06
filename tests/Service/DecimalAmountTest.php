<?php

namespace App\Tests\Service;

use App\Service\DecimalAmount;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DecimalAmountTest extends TestCase
{
    public static function amounts(): iterable
    {
        yield ['0', '0.00'];
        yield ['00,00', '0.00'];
        yield ['000001.20', '1.20'];
        yield [' 125,5 ', '125.50'];
        yield ['99999999.99', '99999999.99'];
    }

    #[DataProvider('amounts')]
    public function testExactNormalizationIgnoresGlobalBcScale(string $input, string $expected): void
    {
        $previousScale = bcscale(0);
        try {
            self::assertSame($expected, (new DecimalAmount())->normalize($input));
        } finally {
            bcscale($previousScale);
        }
    }

    public static function invalidAmounts(): iterable
    {
        foreach (['0.001', '-1', '1e2', '1,000.00', '100000000', 'NaN', '', '1.2.3'] as $input) {
            yield [$input];
        }
    }

    #[DataProvider('invalidAmounts')]
    public function testInvalidInputIsRejectedInsteadOfTruncated(string $input): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new DecimalAmount())->normalize($input);
    }
}
