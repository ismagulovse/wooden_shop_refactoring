<?php
namespace Wooden;

interface DiscountCalculator
{
    /** Возвращает размер скидки в копейках. */
    public function calculate(int $subtotalKopecks, int $units): int;
}