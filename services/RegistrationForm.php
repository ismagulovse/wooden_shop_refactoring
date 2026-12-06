<?php

class RegistrationForm
{
    public function data(array $posted): array
    {
        return [
            'first_name' => trim($posted['first_name'] ?? ''),
            'last_name' => trim($posted['last_name'] ?? ''),
            'email' => trim($posted['email'] ?? ''),
            'phone' => trim($posted['phone'] ?? ''),
            'password' => $posted['password'] ?? '',
            'password_confirm' => $posted['password_confirm'] ?? '',
        ];
    }

    public function errors(array $data): array
    {
        $errors = [];

        if ($data['first_name'] === '' || $data['last_name'] === '') {
            $errors[] = 'Укажите имя и фамилию.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Некорректный email.';
        }
        if (!preg_match('/^[0-9\+\-\(\)\s]{8,20}$/', $data['phone'])) {
            $errors[] = 'Некорректный телефон.';
        }
        if (mb_strlen($data['password']) < 8) {
            $errors[] = 'Пароль должен быть не короче 8 символов.';
        }
        if ($data['password'] !== $data['password_confirm']) {
            $errors[] = 'Пароли не совпадают.';
        }

        return $errors;
    }
}
