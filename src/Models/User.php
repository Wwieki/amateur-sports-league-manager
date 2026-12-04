<?php

declare(strict_types=1);

class User
{
    public int $id;
    public string $email;
    public string $passwordHash;
    public string $fullName;
    public string $role;
    public bool $isActive;
    public string $createdAt;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->email = (string) ($data['email'] ?? '');
        $this->passwordHash = (string) ($data['password_hash'] ?? '');
        $this->fullName = (string) ($data['full_name'] ?? '');
        $this->role = (string) ($data['role'] ?? 'coach');
        $this->isActive = isset($data['is_active']) ? (bool) $data['is_active'] : true;
        $this->createdAt = (string) ($data['created_at'] ?? '');
    }

    public function getRoleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator',
            'organizer' => 'Organizator Ligi',
            'coach' => 'Trener Drużyny',
            'referee' => 'Sędzia',
            default => 'Użytkownik',
        };
    }
}
