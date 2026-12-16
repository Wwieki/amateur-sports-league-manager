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
        if ($user === null || !PasswordService::verify($password, $user->passwordHash)) {
            return ['success' => false, 'error' => 'Nieprawidłowy adres e-mail lub hasło.'];
        }

        if (!$user->isActive) {
            return ['success' => false, 'error' => 'Konto zostało zablokowane przez administratora.'];
        }

        if (PasswordService::needsRehash($user->passwordHash)) {
            $newHash = PasswordService::hash($password);
            $this->userRepository->updatePassword($user->id, $newHash);
            $user->passwordHash = $newHash;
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
    public function register(
        string $email,
        string $password,
        string $firstName,
        string $lastName,
        ?string $passwordConfirm = null
    ): array {
        $email = trim($email);
        $firstName = trim($firstName);
        $lastName = trim($lastName);

        if ($firstName === '' || $lastName === '' || $email === '' || $password === '') {
            return ['success' => false, 'error' => 'Imię, nazwisko, adres e-mail oraz hasło są wymagane.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Podaj poprawny adres e-mail.'];
        }

        if ($passwordConfirm !== null && $password !== $passwordConfirm) {
            return ['success' => false, 'error' => 'Hasło i jego potwierdzenie nie są identyczne.'];
        }

        $strengthError = PasswordService::validateStrength($password);
        if ($strengthError !== null) {
            return ['success' => false, 'error' => $strengthError];
        }

        if ($this->userRepository->findByEmail($email) !== null) {
            return ['success' => false, 'error' => 'Konto z tym adresem e-mail już istnieje.'];
        }

        $passwordHash = PasswordService::hash($password);
        $userId = $this->userRepository->create($email, $passwordHash, $firstName, $lastName, 'user');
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
    public function updateProfile(int $userId, string $firstName, string $lastName, string $email): array
    {
        $firstName = trim($firstName);
        $lastName = trim($lastName);
        $email = trim($email);

        if ($firstName === '' || $lastName === '' || $email === '') {
            return ['success' => false, 'error' => 'Imię, nazwisko oraz adres e-mail są wymagane.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Podaj poprawny adres e-mail.'];
        }

        $existing = $this->userRepository->findByEmail($email);
        if ($existing !== null && $existing->id !== $userId) {
            return ['success' => false, 'error' => 'Podany adres e-mail jest już zajęty przez innego użytkownika.'];
        }

        $this->userRepository->updateProfile($userId, $firstName, $lastName, $email);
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

        if (!PasswordService::verify($currentPassword, $user->passwordHash)) {
            return ['success' => false, 'error' => 'Obecne hasło jest nieprawidłowe.'];
        }

        $strengthError = PasswordService::validateStrength($newPassword);
        if ($strengthError !== null) {
            return ['success' => false, 'error' => $strengthError];
        }

        if ($newPassword !== $confirmPassword) {
            return ['success' => false, 'error' => 'Nowe hasło i jego potwierdzenie nie są identyczne.'];
        }

        $newHash = PasswordService::hash($newPassword);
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
