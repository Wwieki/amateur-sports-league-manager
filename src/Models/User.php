<?php

declare(strict_types=1);

class User
{
    public int $id;
    public string $email;
    public string $passwordHash;
    public string $firstName;
    public string $lastName;
    public string $fullName;
    public string $role;
    public bool $isActive;
    public string $createdAt;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->email = (string) ($data['email'] ?? '');
        $this->passwordHash = (string) ($data['password_hash'] ?? '');
        $this->firstName = trim((string) ($data['first_name'] ?? ''));
        $this->lastName = trim((string) ($data['last_name'] ?? ''));
        $rawFull = trim((string) ($data['full_name'] ?? ''));

        if ($this->firstName === '' && $rawFull !== '') {
            $parts = preg_split('/\s+/', $rawFull, 2);
            $this->firstName = $parts[0] ?? '';
            $this->lastName = $parts[1] ?? '';
        }

        $combined = trim($this->firstName . ' ' . $this->lastName);
        $this->fullName = $combined !== '' ? $combined : $rawFull;
        $this->role = (string) ($data['role'] ?? 'user');
        $this->isActive = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $this->createdAt = (string) ($data['created_at'] ?? '');
    }

    public function getFullName(): string
    {
        $combined = trim($this->firstName . ' ' . $this->lastName);
        return $combined !== '' ? $combined : $this->fullName;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function getRoleLabel(): string
    {
        return $this->isAdmin() ? 'Administrator' : 'Użytkownik';
    }
}
