<?php

class Stock
{
    public function __construct(private PDO $db)
    {
    }

    public function lockItems(array $items): array
    {
        $productLock = $this->db->prepare('SELECT name, price, stock FROM products WHERE id=:id AND deleted_at IS NULL AND is_active=1 FOR UPDATE');
        usort($items, static fn($a, $b) => $a['product_id'] <=> $b['product_id']);
        foreach ($items as &$item) {
            $productLock->execute(['id' => $item['product_id']]);
            $fresh = $productLock->fetch();
            if (!$fresh || (int)$fresh['stock'] < (int)$item['quantity']) {
                throw new DomainException('Недостаточно товара на складе.');
            }
            $item['price'] = $fresh['price'];
            $item['name'] = $fresh['name'];
        }
        unset($item);

        return $items;
    }

    public function orderItems(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll();
    }

    public function decrease(array $items): void
    {
        $stmt = $this->db->prepare('
            UPDATE products
            SET stock = stock - :qty, updated_at = NOW()
            WHERE id = :product_id
              AND deleted_at IS NULL
              AND is_active = 1
              AND stock >= :required_qty
        ');

        foreach ($items as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $productId = (int) ($item['product_id'] ?? 0);

            if ($productId < 1) {
                throw new RuntimeException('Некорректный товар в заказе.');
            }

            $stmt->execute([
                'qty' => $qty,
                'required_qty' => $qty,
                'product_id' => $productId,
            ]);

            if ($stmt->rowCount() < 1) {
                throw new RuntimeException('Недостаточно товара на складе.');
            }
        }
    }

    public function increase(array $items): void
    {
        $stmt = $this->db->prepare('
            UPDATE products
            SET stock = stock + :qty, updated_at = NOW()
            WHERE id = :product_id
        ');

        foreach ($items as $item) {
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId < 1) {
                continue;
            }

            $stmt->execute([
                'qty' => $qty,
                'product_id' => $productId,
            ]);
        }
    }
}
