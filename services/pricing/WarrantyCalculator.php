<?php
namespace Wooden;

interface WarrantyCalculator
{
    /** Возвращает стоимость услуги в копейках. */
    public function calculate(int $subtotalKopecks, int $units, int $months): int;
}