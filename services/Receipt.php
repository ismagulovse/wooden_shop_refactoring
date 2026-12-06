<?php

class Receipt
{
    public function preview(array $form, ?array $user): array
    {
        return $this->data(new DateTimeImmutable('now'), [
            'name' => $form['customer_name'] ?? ($user['first_name'] . ' ' . $user['last_name']),
            'phone' => $form['customer_phone'] ?? $user['phone'],
            'email' => $form['customer_email'] ?? $user['email'],
        ]);
    }

    public function order(array $order): array
    {
        return $this->data(new DateTimeImmutable($order['created_at']), [
            'name' => $order['customer_name'],
            'phone' => $order['customer_phone'],
            'email' => $order['customer_email'],
        ]);
    }

    private function data(DateTimeImmutable $orderDate, array $customer): array
    {
        $deliveryDate = $orderDate->modify('+7 days');

        return [
            'orderDateText' => $orderDate->format('d.m.Y H:i'),
            'deliveryDateText' => $deliveryDate->format('d.m.Y H:i'),
            'customer' => $customer,
            'supplier' => [
                'name' => 'Wooden Shop',
                'contact' => '+7 (900) 000-00-00',
                'email' => 'hello@wooden.local',
                'address' => 'г. Ханты-Мансийск, ул. Чехова, 16',
            ],
        ];
    }
}
