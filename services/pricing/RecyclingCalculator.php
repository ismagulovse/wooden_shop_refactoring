<?php
namespace Wooden;

interface RecyclingCalculator
{
    /** Возвращает стоимость услуги в копейках. */
    public function calculate(int $weightKg, int $pieces): int;
}