<?php

class AuthService
{
    private $userRepository;

    public function __construct($userRepository)
    {
        $this->userRepository = $userRepository;
    }

    public function login($email, $password)
    {
        $user = $this->userRepository->findByEmail(trim($email));
        if ($user === null) {
            return null;
        }

        if (!password_verify($password, $user->passwordHash)) {
            return null;
        }

        $_SESSION['user_id'] = $user->id;
        return $user;
    }

    public function logout()
    {
        unset($_SESSION['user_id']);
    }

    public function getCurrentUser()
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        return $this->userRepository->findById((int) $_SESSION['user_id']);
    }
}
