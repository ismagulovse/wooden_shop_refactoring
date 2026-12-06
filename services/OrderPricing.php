<?php
namespace Wooden;

foreach (['Delivery', 'Packaging', 'Assembly', 'Discount', 'Warranty', 'Recycling'] as $file) {
    require_once __DIR__ . '/pricing/' . $file . '.php';
}

final class OrderPricing
{
    public const OPTIONS = [
        'delivery_method' => ['pickup' => 'Самовывоз — бесплатно', 'courier' => 'Курьер', 'freight' => 'Грузовой перевозчик'],
        'packaging' => ['none' => 'Без дополнительной упаковки', 'protective' => 'Защитная упаковка', 'crate' => 'Деревянные короба'],
        'assembly' => ['none' => 'Без сборки', 'workshop' => 'Сборка в мастерской', 'onsite' => 'Сборка на месте'],
        'warranty' => ['none' => 'Без дополнительной гарантии', 'extended' => 'Гарантия от стоимости мебели', 'fixed' => 'Фиксированная гарантия'],
        'recycling' => ['none' => 'Без вывоза', 'weight' => 'Вывоз по весу', 'items' => 'Вывоз по количеству'],
    ];
    public const DEFAULTS = ['delivery_method' => 'pickup', 'packaging' => 'none', 'assembly' => 'none', 'warranty' => 'none', 'recycling' => 'none', 'distance' => 0, 'weight' => 1, 'months' => 12, 'old_weight' => 1, 'old_units' => 1];
    public const LIMITS = ['distance' => [0, 1000], 'weight' => [1, 5000], 'months' => [1, 60], 'old_weight' => [1, 5000], 'old_units' => [1, 100]];

    public function options(array $input): array
    {
        $options = self::DEFAULTS;
        foreach (self::OPTIONS as $key => $allowed) {
            $value = $input[$key] ?? $options[$key];
            if (!is_string($value) || !isset($allowed[$value])) {
                throw new \DomainException('Выберите допустимый вариант услуги.');
            }
            $options[$key] = $value;
        }
        foreach (self::LIMITS as $key => [$min, $max]) {
            $raw = $input[$key] ?? $options[$key];
            $value = is_scalar($raw) ? filter_var($raw, FILTER_VALIDATE_INT) : false;
            if ($value === false || $value < $min || $value > $max) {
                throw new \DomainException('Проверьте расстояние, вес, количество и срок гарантии.');
            }
            $options[$key] = $value;
        }
        return $options;
    }

    public function calculate(array $items, array $input): array
    {
        $options = $this->options($input);
        [$subtotal, $units] = $this->cartTotals($items);

        $lines = array_values(array_filter([
            $this->delivery($options),
            $this->packaging($options, $units),
            $this->assembly($options, $units),
            $this->discount($subtotal, $units),
            $this->warranty($options, $subtotal, $units),
            $this->recycling($options),
        ]));

        return [
            'options' => $options,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'total' => $subtotal + array_sum(array_column($lines, 'amount')),
        ];
    }

    private function cartTotals(array $items): array
    {
        $subtotal = 0;
        $units = 0;
        foreach ($items as $item) {
            $quantity = (int)$item['quantity'];
            if ($quantity < 1 || (float)$item['price'] < 0) {
                throw new \DomainException('Некорректная позиция корзины.');
            }
            $subtotal += (int)round((float)$item['price'] * 100) * $quantity;
            $units += $quantity;
        }
        if ($units === 0) {
            throw new \DomainException('Корзина пуста.');
        }

        return [$subtotal, $units];
    }

    private function delivery(array $o): array
    {
        if ($o['delivery_method'] === 'courier') {
            $calculator = new CourierDelivery();
            $label = 'Курьер: ' . $o['distance'] . ' км';
        } elseif ($o['delivery_method'] === 'freight') {
            $calculator = new FreightDelivery();
            $label = 'Грузовая доставка: ' . $o['weight'] . ' кг';
        } else {
            return $this->line('delivery', 'Самовывоз', 0);
        }

        return $this->line('delivery', $label, $calculator->calculate($o['distance'], $o['weight']));
    }

    private function packaging(array $o, int $units): ?array
    {
        if ($o['packaging'] === 'protective') {
            $calculator = new ProtectivePackaging();
            $label = 'Защитная упаковка: ' . $units . ' шт.';
        } elseif ($o['packaging'] === 'crate') {
            $calculator = new CratePackaging();
            $label = 'Деревянные короба: ' . $units . ' предметов';
        } else {
            return null;
        }

        return $this->line('packaging', $label, $calculator->calculate($units));
    }

    private function assembly(array $o, int $units): ?array
    {
        if ($o['assembly'] === 'workshop') {
            $calculator = new WorkshopAssembly();
            $label = 'Сборка в мастерской: ' . $units . ' шт.';
        } elseif ($o['assembly'] === 'onsite') {
            $calculator = new OnSiteAssembly();
            $label = 'Выездная сборка: ' . $units . ' шт., ' . $o['distance'] . ' км';
        } else {
            return null;
        }

        return $this->line('assembly', $label, $calculator->calculate($units, $o['distance']));
    }

    private function discount(int $subtotal, int $units): array
    {
        // Скидки не суммируются: покупателю автоматически применяется большая.
        $orderAmountDiscount = (new OrderAmountDiscount())->calculate($subtotal, $units);
        $bundleDiscount = (new BundleDiscount())->calculate($subtotal, $units);

        return $this->line('discount', $bundleDiscount > $orderAmountDiscount ? 'Скидка за комплект' : 'Скидка на сумму покупки', -max($orderAmountDiscount, $bundleDiscount));
    }

    private function warranty(array $o, int $subtotal, int $units): ?array
    {
        if ($o['warranty'] === 'extended') {
            $calculator = new ExtendedWarranty();
            $label = 'Гарантия от стоимости: ' . $o['months'] . ' мес.';
        } elseif ($o['warranty'] === 'fixed') {
            $calculator = new FixedWarranty();
            $label = 'Фиксированная гарантия: ' . $o['months'] . ' мес.';
        } else {
            return null;
        }

        return $this->line('warranty', $label, $calculator->calculate($subtotal, $units, $o['months']));
    }

    private function recycling(array $o): ?array
    {
        if ($o['recycling'] === 'weight') {
            $calculator = new WeightRecycling();
            $label = 'Вывоз старой мебели: ' . $o['old_weight'] . ' кг';
        } elseif ($o['recycling'] === 'items') {
            $calculator = new ItemRecycling();
            $label = 'Вывоз старой мебели: ' . $o['old_units'] . ' шт.';
        } else {
            return null;
        }

        return $this->line('recycling', $label, $calculator->calculate($o['old_weight'], $o['old_units']));
    }

    private function line(string $code, string $label, int $amount): array
    {
        return ['code' => $code, 'label' => $label, 'amount' => $amount];
    }
}
