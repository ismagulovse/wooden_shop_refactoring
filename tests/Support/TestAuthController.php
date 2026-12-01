<?php

// Перехват перехода останавливает регистрацию, как настоящий redirect() с exit.
final class Redirected extends RuntimeException
{
}

final class TestAuthController extends AuthController
{
    protected function redirect(string $path): void
    {
        throw new Redirected($path);
    }
}
