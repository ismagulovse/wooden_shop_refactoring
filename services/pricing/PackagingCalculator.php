<?php
namespace Wooden;

interface PackagingCalculator
{
    /** Возвращает стоимость услуги в копейках. */
    public function calculate(int $units): int;
}