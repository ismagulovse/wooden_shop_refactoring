<?php
namespace Wooden;

require_once __DIR__ . '/WarrantyCalculator.php';

final class ExtendedWarranty implements WarrantyCalculator
{
    private const ANNUAL_PERCENT = 2;
    private const MONTHS_PER_YEAR = 12;
    private const PERCENT_DIVISOR = 100;

    public function calculate(int $subtotalKopecks, int $units, int $months): int
    {
        // Любая часть года оплачивается как полный год дополнительной гарантии.
        return $this->annualPremium($subtotalKopecks) * (int) ceil($months / self::MONTHS_PER_YEAR);
    }

    private function annualPremium(int $coveredValue): int
    {
        return intdiv($coveredValue * self::ANNUAL_PERCENT, self::PERCENT_DIVISOR);
    }
}

final class FixedWarranty implements WarrantyCalculator
{
    private const UNIT_PRICE_RUBLES = 500;
    private const MONTHS_PER_YEAR = 12;

    public function calculate(int $subtotalKopecks, int $units, int $months): int
    {
        return $units * self::UNIT_PRICE_RUBLES * (int) ceil($months / self::MONTHS_PER_YEAR) * 100;
    }
}
