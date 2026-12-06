<?php

class CheckoutForm
{
    public function data(array $posted): array
    {
        return [
            'customer_name' => trim($posted['customer_name'] ?? ''),
            'customer_phone' => trim($posted['customer_phone'] ?? ''),
            'customer_email' => trim($posted['customer_email'] ?? ''),
            'delivery_address' => trim($posted['delivery_address'] ?? ''),
            'comment' => trim($posted['comment'] ?? ''),
            'payment_method' => trim($posted['payment_method'] ?? ''),
            'delivery_method' => trim($posted['delivery_method'] ?? ''),
        ];
    }

    public function errors(array $data): array
    {
        if ($data['customer_name'] === ''
            || $data['customer_phone'] === ''
            || $data['delivery_address'] === ''
            || !filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL)
            || !in_array($data['payment_method'], ['card', 'cash'], true)) {
            return ['Проверьте корректность данных для заказа.'];
        }

        return [];
    }
}
