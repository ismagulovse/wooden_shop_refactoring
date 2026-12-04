<?php
require_once __DIR__ . '/../services/OrderPricing.php';
require_once __DIR__ . '/../services/OrderCancellationRule.php';
class Order extends BaseModel
{
    public const STATUSES = ['new', 'processing', 'confirmed', 'shipped', 'delivered', 'cancelled'];

    public function createFromCart(int $userId, array $payload, array $options): int
    {
        $this->db->beginTransaction();

        try {
            $this->lockCart($userId);
            $items = (new Cart())->items($userId);
            $items = $this->lockItems($items);
            $quote = (new \Wooden\OrderPricing())->calculate($items, $options);
            $this->checkQuote($quote, $options);
            $this->decreaseStockByItems($items);

            $orderId = $this->saveOrder($userId, $payload, $quote);
            $this->saveItems($orderId, $items);
            $this->saveCharges($orderId, $quote['lines']);
            (new Cart())->clear($userId);
            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function lockCart(int $userId): void
    {
        // Блокировка корзины сериализует повторное оформление одним пользователем.
        $lock = $this->db->prepare('SELECT id FROM carts WHERE user_id=:uid FOR UPDATE');
        $lock->execute(['uid' => $userId]);
        if (!$lock->fetchColumn()) {
            throw new DomainException('Корзина пуста.');
        }
    }

    private function lockItems(array $items): array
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

    private function checkQuote(array $quote, array $options): void
    {
        $fingerprint = hash('sha256', json_encode($quote, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        if (!is_string($options['quote_fingerprint'] ?? null) || !hash_equals($fingerprint, $options['quote_fingerprint'])) {
            throw new DomainException('Состав или стоимость заказа изменились. Проверьте обновлённый чек и подтвердите заказ ещё раз.');
        }
    }

    private function saveOrder(int $userId, array $payload, array $quote): int
    {
        $stmt = $this->db->prepare('INSERT INTO orders (user_id,status,customer_name,customer_phone,customer_email,delivery_address,comment,payment_method,delivery_method,total_amount,created_at,updated_at) VALUES (:user_id,:status,:customer_name,:customer_phone,:customer_email,:delivery_address,:comment,:payment_method,:delivery_method,:total_amount,NOW(),NOW())');
        $stmt->execute([
            'user_id' => $userId,
            'status' => 'new',
            'customer_name' => $payload['customer_name'],
            'customer_phone' => $payload['customer_phone'],
            'customer_email' => $payload['customer_email'],
            'delivery_address' => $payload['delivery_address'],
            'comment' => $payload['comment'],
            'payment_method' => $payload['payment_method'],
            'delivery_method' => $quote['options']['delivery_method'],
            'total_amount' => number_format($quote['total'] / 100, 2, '.', ''),
        ]);

        return (int) $this->db->lastInsertId();
    }

    private function saveItems(int $orderId, array $items): void
    {
        $itemStmt = $this->db->prepare('INSERT INTO order_items (order_id,product_id,product_name,price,quantity,total,created_at) VALUES (:order_id,:product_id,:product_name,:price,:quantity,:total,NOW())');
        foreach ($items as $item) {
            $lineTotal = ((float) $item['price']) * ((int) $item['quantity']);
            $itemStmt->execute([
                'order_id' => $orderId,
                'product_id' => $item['product_id'],
                'product_name' => $item['name'],
                'price' => $item['price'],
                'quantity' => $item['quantity'],
                'total' => $lineTotal,
            ]);
        }
    }

    private function saveCharges(int $orderId, array $lines): void
    {
        $charge = $this->db->prepare('INSERT INTO order_charges (order_id, code, label, amount) VALUES (:order_id,:code,:label,:amount)');
        foreach ($lines as $line) {
            $charge->execute(['order_id' => $orderId, 'code' => $line['code'], 'label' => $line['label'], 'amount' => number_format($line['amount'] / 100, 2, '.', '')]);
        }
    }

    public function listByUser(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT *, NOW() AS database_time FROM orders WHERE user_id=:uid AND deleted_at IS NULL ORDER BY created_at DESC');
        $stmt->execute(['uid' => $userId]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $rule = new OrderCancellationRule();

        foreach ($orders as $i => $order) {
            $orders[$i]['can_cancel'] = $rule->canCancel($order, $order['database_time']);
            $orders[$i]['cancel_remaining_seconds'] = $rule->getRemainingSeconds($order['created_at'], $order['database_time']);
        }

        return $orders;
    }

    public function all(bool $withDeleted = true): array
    {
        $sql = 'SELECT o.*, u.email FROM orders o LEFT JOIN users u ON u.id=o.user_id';
        if (!$withDeleted) {
            $sql .= ' WHERE o.deleted_at IS NULL';
        }
        $sql .= ' ORDER BY o.created_at DESC';

        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT o.*, u.email FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=:id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $items = $this->db->prepare('SELECT * FROM order_items WHERE order_id=:id ORDER BY id');
        $items->execute(['id' => $id]);
        $order['items'] = $items->fetchAll();
        $charges = $this->db->prepare('SELECT code, label, amount FROM order_charges WHERE order_id=:id ORDER BY id');
        $charges->execute(['id' => $id]);
        $order['charges'] = $charges->fetchAll();
        return $order;
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $lockStmt = $this->db->prepare('SELECT status FROM orders WHERE id = :id LIMIT 1 FOR UPDATE');
            $lockStmt->execute(['id' => $id]);
            $currentStatus = $lockStmt->fetchColumn();
            if ($currentStatus === false) {
                $this->db->rollBack();
                return false;
            }

            $currentStatus = (string) $currentStatus;
            if ($currentStatus === $status) {
                $this->db->commit();
                return true;
            }

            $isCancellation = $currentStatus !== 'cancelled' && $status === 'cancelled';
            $isReactivation = $currentStatus === 'cancelled' && $status !== 'cancelled';

            $items = $this->orderItemsForStock((int) $id);

            if ($isReactivation) {
                $this->decreaseStockByItems($items);
            }

            $stmt = $this->db->prepare('UPDATE orders SET status=:status,updated_at=NOW() WHERE id=:id');
            $stmt->execute(['id' => $id, 'status' => $status]);

            if ($isCancellation) {
                $this->increaseStockByItems($items);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE orders SET deleted_at=NOW(),updated_at=NOW() WHERE id=:id');
        $stmt->execute(['id' => $id]);
    }

    public function restore(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE orders SET deleted_at=NULL,updated_at=NOW() WHERE id=:id');
        $stmt->execute(['id' => $id]);
    }

    public function cancelByUser(int $orderId, int $userId): bool
    {
        $this->db->beginTransaction();
        try {
            // Блокируем заказ до конца отмены, чтобы его не изменили одновременно.
            $stmt = $this->db->prepare("
                SELECT *, NOW() AS database_time FROM orders
                WHERE id = :id
                  AND user_id = :user_id
                FOR UPDATE
            ");
            $stmt->execute([
                'id' => $orderId,
                'user_id' => $userId,
            ]);

            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            $rule = new OrderCancellationRule();
            if (!$order || !$rule->canCancel($order, $order['database_time'])) {
                $this->db->rollBack();
                return false;
            }

            $stmt = $this->db->prepare("UPDATE orders SET status='cancelled', updated_at=NOW() WHERE id=:id");
            $stmt->execute(['id' => $orderId]);
            $this->increaseStockByItems($this->orderItemsForStock($orderId));
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return false;
        }
    }

    private function orderItemsForStock(int $orderId): array
    {
        $stmt = $this->db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :order_id');
        $stmt->execute(['order_id' => $orderId]);
        return $stmt->fetchAll();
    }

    private function decreaseStockByItems(array $items): void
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

    private function increaseStockByItems(array $items): void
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

