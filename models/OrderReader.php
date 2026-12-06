<?php
require_once __DIR__ . '/../services/OrderCancellationRule.php';

class OrderReader extends BaseModel
{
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
}
