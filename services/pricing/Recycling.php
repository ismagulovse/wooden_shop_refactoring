<?php
namespace Wooden;

require_once __DIR__ . '/RecyclingCalculator.php';

final class WeightRecycling implements RecyclingCalculator
{
    private const INCLUDED_KG = 20;
    private const BASE_FEE_KOPECKS = 50000;
    private const KG_RATE_KOPECKS = 1500;

    public function calculate(int $weightKg, int $pieces): int
    {
        $billableKg = max(0, $weightKg - self::INCLUDED_KG);
        return self::BASE_FEE_KOPECKS + $this->disposalCharge($billableKg);
    }

    private function disposalCharge(int $billableKg): int
    {
        return $billableKg * self::KG_RATE_KOPECKS;
    }
}

final class ItemRecycling implements RecyclingCalculator
{
    private const BASE_FEE_KOPECKS = 30000;
    private const ITEM_RATE_KOPECKS = 40000;

    public function calculate(int $weightKg, int $pieces): int
    {
        return self::BASE_FEE_KOPECKS + $pieces * self::ITEM_RATE_KOPECKS;
    }
}
