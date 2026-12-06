<?php
namespace Wooden;

require_once __DIR__ . '/DiscountCalculator.php';

final class OrderAmountDiscount implements DiscountCalculator
{
    private const HIGH_TIER_THRESHOLD_KOPECKS = 10000000;
    private const HIGH_TIER_PERCENT = 7;
    private const BASE_TIER_PERCENT = 3;
    private const PERCENT_DIVISOR = 100;

    public function calculate(int $subtotalKopecks, int $units): int
    {
        return $this->tierDiscount($subtotalKopecks);
    }

    private function tierDiscount(int $eligibleAmount): int
    {
        // Повышенная скидка действует при сумме от 100 000 рублей.
        $percent = $eligibleAmount >= self::HIGH_TIER_THRESHOLD_KOPECKS ? self::HIGH_TIER_PERCENT : self::BASE_TIER_PERCENT;
        // Дробная копейка скидки отбрасывается, чтобы результат оставался целым числом копеек.
        return intdiv($eligibleAmount * $percent, self::PERCENT_DIVISOR);
    }
}

final class BundleDiscount implements DiscountCalculator
{
    private const MIN_UNITS = 3;
    private const DISCOUNT_PERCENT = 5;
    private const PERCENT_DIVISOR = 100;

    public function calculate(int $subtotalKopecks, int $units): int
    {
        return $units >= self::MIN_UNITS ? intdiv($subtotalKopecks * self::DISCOUNT_PERCENT, self::PERCENT_DIVISOR) : 0;
    }
}
