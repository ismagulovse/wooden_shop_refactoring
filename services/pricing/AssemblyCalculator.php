<?php
namespace Wooden;

interface AssemblyCalculator
{
    /** Возвращает стоимость услуги в копейках. */
    public function calculate(int $units, int $distanceKm): int;
}