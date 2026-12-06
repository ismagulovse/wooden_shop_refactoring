<?php
namespace Wooden;

interface DeliveryCalculator
{
    /** Возвращает стоимость услуги в копейках. */
    public function calculate(int $distanceKm, int $weightKg): int;
}