<?php

declare(strict_types=1);

class UserRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function findByEmail(string $email): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();

        return $row ? new User($row) : null;
    }

    public function findById(int $id): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? new User($row) : null;
    }

    /**
     * @return User[]
     */
    public function findAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM users ORDER BY id ASC');
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new User($row), $rows);
    }

    /**
     * @return User[]
     */
    public function findByRole(string $role): array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE role = :role AND is_active = 1 ORDER BY full_name ASC');
        $stmt->execute(['role' => $role]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new User($row), $rows);
    }

    public function create(string $email, string $passwordHash, string $fullName, string $role = 'coach'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (email, password_hash, full_name, role, is_active) VALUES (:email, :password_hash, :full_name, :role, 1)'
        );
        $stmt->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
            'full_name' => $fullName,
            'role' => $role,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $fullName, string $email): void
    {
        $stmt = $this->db->prepare('UPDATE users SET full_name = :full_name, email = :email WHERE id = :id');
        $stmt->execute([
            'full_name' => $fullName,
            'email' => $email,
            'id' => $id,
        ]);
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $stmt->execute([
            'password_hash' => $passwordHash,
            'id' => $id,
        ]);
    }

    public function updateRoleAndStatus(int $id, string $role, bool $isActive): void
    {
        $stmt = $this->db->prepare('UPDATE users SET role = :role, is_active = :is_active WHERE id = :id');
        $stmt->execute([
            'role' => $role,
            'is_active' => $isActive ? 1 : 0,
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
}
