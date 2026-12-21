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

    /**
     * @return User[]
     */
    public function findActiveUsers(): array
    {
        $stmt = $this->db->query('SELECT * FROM users WHERE is_active = 1 ORDER BY last_name ASC, first_name ASC, full_name ASC');
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new User($row), $rows);
    }

    /**
     * @return User[]
     */
    public function findActiveNotRefereeInLeague(int $leagueId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*
             FROM users u
             WHERE u.is_active = 1
               AND NOT EXISTS (
                   SELECT 1 FROM league_referees lr
                   WHERE lr.league_id = :league_id AND lr.user_id = u.id
               )
             ORDER BY u.last_name ASC, u.first_name ASC, u.full_name ASC'
        );
        $stmt->execute(['league_id' => $leagueId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new User($row), $rows);
    }

    /**
     * @return User[]
     */
    public function findActiveNotCoachInLeague(int $leagueId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*
             FROM users u
             WHERE u.is_active = 1
               AND NOT EXISTS (
                   SELECT 1 FROM league_coaches lc
                   WHERE lc.league_id = :league_id AND lc.user_id = u.id
               )
             ORDER BY u.last_name ASC, u.first_name ASC, u.full_name ASC'
        );
        $stmt->execute(['league_id' => $leagueId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new User($row), $rows);
    }

    public function create(string $email, string $passwordHash, string $firstName, string $lastName, string $role = 'user'): int
    {
        $firstName = trim($firstName);
        $lastName = trim($lastName);
        $fullName = trim($firstName . ' ' . $lastName);

        $stmt = $this->db->prepare(
            'INSERT INTO users (email, password_hash, first_name, last_name, full_name, role, is_active)
             VALUES (:email, :password_hash, :first_name, :last_name, :full_name, :role, 1)'
        );
        $stmt->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'full_name' => $fullName,
            'role' => $role,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $firstName, string $lastName, string $email): void
    {
        $firstName = trim($firstName);
        $lastName = trim($lastName);
        $fullName = trim($firstName . ' ' . $lastName);

        $stmt = $this->db->prepare(
            'UPDATE users
             SET first_name = :first_name,
                 last_name = :last_name,
                 full_name = :full_name,
                 email = :email
             WHERE id = :id'
        );
        $stmt->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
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
