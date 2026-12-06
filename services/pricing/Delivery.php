<?php
namespace Wooden;

require_once __DIR__ . '/DeliveryCalculator.php';

final class CourierDelivery implements DeliveryCalculator
{
    // Стоимость указана в копейках.
    private const BASE_FEE = 60000;
    private const KM_RATE = 2500;
    private const INCLUDED_KM = 10;

    public function calculate(int $distanceKm, int $weightKg): int
    {
        return self::BASE_FEE + $this->distanceCharge($distanceKm);
    }

    private function distanceCharge(int $tripKm): int
    {
        // Первые 10 км входят в базовую стоимость; доплата считается только за превышение.
        return max(0, $tripKm - self::INCLUDED_KM) * self::KM_RATE;
    }
}

final class FreightDelivery implements DeliveryCalculator
{
    private const BASE_FEE_RUBLES = 900;
    private const KG_PER_STEP = 10;
    private const STEP_RATE_RUBLES = 120;

    public function calculate(int $distanceKm, int $weightKg): int
    {
        return (self::BASE_FEE_RUBLES + (int) ceil($weightKg / self::KG_PER_STEP) * self::STEP_RATE_RUBLES) * 100;
    }
}
