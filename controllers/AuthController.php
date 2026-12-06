<?php
require_once __DIR__ . '/../services/RegistrationForm.php';

class AuthController extends BaseController
{
    public function __construct(private ?User $users = null)
    {
    }

    public function showRegister(): void
    {
        if (is_logged_in()) {
            redirect('/profile');
        }

        $this->render('auth/register', ['title' => 'Регистрация']);
    }

    public function register(): void
    {
        verify_csrf();

        $form = new RegistrationForm();
        $data = $form->data($_POST);
        $errors = $form->errors($data);

        $userModel = $this->users ?? new User();
        if ($userModel->findByEmail($data['email'])) {
            $errors[] = 'Пользователь с таким email уже существует.';
        }

        if ($errors) {
            flash('auth', implode(' ', $errors), 'error');
            $this->redirect('/register');
        }

        $user = $this->createUser($userModel, $data);
        $this->signIn($user);

        flash('main', 'Регистрация успешна. Добро пожаловать в Wooden!');
        $this->redirect('/profile');
    }

    private function createUser(User $userModel, array $data): ?array
    {
        $userId = $userModel->create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);

        return $userModel->findById($userId);
    }

    private function signIn(?array $user): void
    {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'status' => $user['status'],
        ];
    }

    protected function redirect(string $path): void
    {
        redirect($path);
    }

    public function showLogin(): void
    {
        if (is_logged_in()) {
            redirect('/profile');
        }

        $this->render('auth/login', ['title' => 'Вход']);
    }

    public function login(): void
    {
        verify_csrf();

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            flash('auth', 'Введите корректные учетные данные.', 'error');
            redirect('/login');
        }

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            flash('auth', 'Неверный email или пароль.', 'error');
            redirect('/login');
        }

        if ($user['deleted_at'] !== null || $user['status'] !== 'active') {
            flash('auth', 'Учетная запись недоступна.', 'error');
            redirect('/login');
        }

        $this->signIn($user);

        flash('main', 'Вы успешно вошли.');
        redirect('/profile');
    }

    public function logout(): void
    {
        verify_csrf();
        unset($_SESSION['user']);
        flash('main', 'Вы вышли из аккаунта.');
        redirect('/');
    }
}

