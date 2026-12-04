<?php

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Support/TestAuthController.php';

final class AuthControllerTest extends TestCase
{
    private User&MockObject $users;
    private TestAuthController $controller;
    private array $savedPost;
    private array $savedSession;

    protected function setUp(): void
    {
        $this->savedPost = $_POST;
        $this->savedSession = $_SESSION ?? [];
        $_SESSION = ['_csrf' => 'test-token'];
        $_POST = [
            '_csrf' => 'test-token',
            'first_name' => 'Иван',
            'last_name' => 'Иванов',
            'email' => 'ivan@example.com',
            'phone' => '+79991234567',
            'password' => 'password123',
            'password_confirm' => 'password123',
        ];

        $this->users = $this->createMock(User::class);
        $this->controller = new TestAuthController($this->users);
    }

    protected function tearDown(): void
    {
        $_POST = $this->savedPost;
        $_SESSION = $this->savedSession;
    }

    public function testSuccessfulRegistration(): void
    {
        $_POST['first_name'] = ' Иван ';
        $_POST['last_name'] = ' Иванов ';
        $_POST['email'] = ' ivan@example.com ';
        $_POST['phone'] = ' +79991234567 ';

        $this->users->expects($this->once())
            ->method('findByEmail')
            ->with('ivan@example.com')
            ->willReturn(null);
        $this->users->expects($this->once())
            ->method('create')
            ->willReturnCallback(function (array $data): int {
                $hash = $data['password_hash'];
                unset($data['password_hash']);
                $this->assertSame([
                    'first_name' => 'Иван',
                    'last_name' => 'Иванов',
                    'email' => 'ivan@example.com',
                    'phone' => '+79991234567',
                ], $data);
                $this->assertTrue(password_verify('password123', $hash));
                return 1;
            });

        $user = [
            'id' => 1,
            'first_name' => 'Иван',
            'last_name' => 'Иванов',
            'email' => 'ivan@example.com',
            'role' => 'customer',
            'status' => 'active',
        ];
        $this->users->expects($this->once())
            ->method('findById')
            ->with(1)
            ->willReturn($user + ['password_hash' => 'hidden']);

        $this->assertSame('/profile', $this->submit());
        $this->assertSame($user, $_SESSION['user']);
        $this->assertSame([
            'message' => 'Регистрация успешна. Добро пожаловать в Wooden!',
            'type' => 'success',
        ], $_SESSION['flash']['main']);
    }

    public function testEmailAlreadyExists(): void
    {
        $this->assertRejected('Пользователь с таким email уже существует.', ['id' => 2]);
    }

    public function testShortPassword(): void
    {
        $_POST['password'] = 'short';
        $_POST['password_confirm'] = 'short';

        $this->assertRejected('Пароль должен быть не короче 8 символов.');
    }

    public function testEmptyFirstName(): void
    {
        $_POST['first_name'] = ' ';

        $this->assertRejected('Укажите имя и фамилию.');
    }

    public function testEmptyLastName(): void
    {
        $_POST['last_name'] = ' ';

        $this->assertRejected('Укажите имя и фамилию.');
    }

    public function testInvalidEmail(): void
    {
        $_POST['email'] = 'invalid-email';

        $this->assertRejected('Некорректный email.');
    }

    public function testInvalidPhone(): void
    {
        $_POST['phone'] = 'abc';

        $this->assertRejected('Некорректный телефон.');
    }

    public function testPasswordsDoNotMatch(): void
    {
        $_POST['password_confirm'] = 'another-password';

        $this->assertRejected('Пароли не совпадают.');
    }

    private function assertRejected(string $message, ?array $existingUser = null): void
    {
        $this->users->expects($this->once())
            ->method('findByEmail')
            ->with($_POST['email'])
            ->willReturn($existingUser);
        $this->users->expects($this->never())->method('create');
        $this->users->expects($this->never())->method('findById');

        $this->assertSame('/register', $this->submit());
        $this->assertSame([
            'message' => $message,
            'type' => 'error',
        ], $_SESSION['flash']['auth']);
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    private function submit(): string
    {
        try {
            $this->controller->register();
        } catch (Redirected $e) {
            return $e->getMessage();
        }

        $this->fail('Ожидалось перенаправление после регистрации.');
    }
}
