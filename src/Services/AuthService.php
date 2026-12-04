<?php

declare(strict_types=1);

class AuthService
{
    private UserRepository $userRepository;

    public function __construct(UserRepository $userRepository)
    {
        $this->userRepository = $userRepository;
    }

    /**
     * @return array{success: bool, user?: User, error?: string}
     */
    public function login(string $email, string $password): array
    {
        $user = $this->userRepository->findByEmail(trim($email));
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            return ['success' => false, 'error' => 'Nieprawidłowy adres e-mail lub hasło.'];
        }

        if (!$user->isActive) {
            return ['success' => false, 'error' => 'Konto zostało zablokowane przez administratora.'];
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $user->id;

        return ['success' => true, 'user' => $user];
    }

    /**
     * @return array{success: bool, error?: string, user?: User}
     */
    public function register(string $email, string $password, string $fullName, string $role = 'coach'): array
    {
        $email = trim($email);
        $fullName = trim($fullName);

        if ($email === '' || $password === '' || $fullName === '') {
            return ['success' => false, 'error' => 'Wszystkie pola są wymagane.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Podaj poprawny adres e-mail.'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'error' => 'Hasło musi mieć co najmniej 6 znaków.'];
        }

        $allowedRoles = ['organizer', 'coach', 'referee'];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'coach';
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            return ['success' => false, 'error' => 'Konto z tym adresem e-mail już istnieje.'];
        }

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $userId = $this->userRepository->create($email, $passwordHash, $fullName, $role);
        $user = $this->userRepository->findById($userId);

        if ($user !== null) {
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION['user_id'] = $user->id;
        }

        return ['success' => true, 'user' => $user];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function updateProfile(int $userId, string $fullName, string $email): array
    {
        $fullName = trim($fullName);
        $email = trim($email);

        if ($fullName === '' || $email === '') {
            return ['success' => false, 'error' => 'Imię i nazwisko oraz adres e-mail są wymagane.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Podaj poprawny adres e-mail.'];
        }

        $existing = $this->userRepository->findByEmail($email);
        if ($existing !== null && $existing->id !== $userId) {
            return ['success' => false, 'error' => 'Podany adres e-mail jest już zajęty przez innego użytkownika.'];
        }

        $this->userRepository->updateProfile($userId, $fullName, $email);
        return ['success' => true];
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirmPassword): array
    {
        $user = $this->userRepository->findById($userId);
        if ($user === null) {
            return ['success' => false, 'error' => 'Użytkownik nie istnieje.'];
        }

        if (!password_verify($currentPassword, $user->passwordHash)) {
            return ['success' => false, 'error' => 'Obecne hasło jest nieprawidłowe.'];
        }

        if (strlen($newPassword) < 6) {
            return ['success' => false, 'error' => 'Nowe hasło musi mieć co najmniej 6 znaków.'];
        }

        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'Nowe hasło i jego potwierdzenie nie są identyczne.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->userRepository->updatePassword($userId, $newHash);

        return ['success' => true];
    }

    public function logout(): void
    {
        unset($_SESSION['user_id']);
    }

    public function getCurrentUser(): ?User
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $user = $this->userRepository->findById((int) $_SESSION['user_id']);
        if ($user === null || !$user->isActive) {
            unset($_SESSION['user_id']);
            return null;
        }

        return $user;
    }
}
