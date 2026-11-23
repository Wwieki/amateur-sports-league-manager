<?php

class AuthController
{
    private $authService;

    public function __construct($authService)
    {
        $this->authService = $authService;
    }

    public function handleLogin()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $email = isset($_POST['email']) ? $_POST['email'] : '';
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $user = $this->authService->login($email, $password);

        if ($user !== null) {
            $_SESSION['flash_success'] = 'Zalogowano jako ' . $user->fullName . ' (' . $user->getRoleLabel() . ').';
            header('Location: index.php?page=home');
            exit;
        }

        $_SESSION['flash_error'] = 'Nieprawidłowy adres e-mail lub hasło.';
        header('Location: index.php?page=login');
        exit;
    }

    public function logout()
    {
        $this->authService->logout();
        $_SESSION['flash_success'] = 'Wylogowano z systemu.';
        header('Location: index.php?page=home');
        exit;
    }
}
