<?php

declare(strict_types=1);

class PlayerRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return Player[]
     */
    public function findByTeamId(int $teamId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM players WHERE team_id = :team_id ORDER BY jersey_number ASC, last_name ASC'
        );
        $stmt->execute(['team_id' => $teamId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new Player($row), $rows);
    }

    public function findById(int $id): ?Player
    {
        $stmt = $this->db->prepare('SELECT * FROM players WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? new Player($row) : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByLeagueId(int $leagueId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, t.name AS team_name
             FROM players p
             INNER JOIN teams t ON p.team_id = t.id
             WHERE t.league_id = :league_id
             ORDER BY t.name ASC, p.jersey_number ASC, p.last_name ASC'
        );
        $stmt->execute(['league_id' => $leagueId]);

        return $stmt->fetchAll();
    }

    public function create(int $teamId, string $firstName, string $lastName, ?int $jerseyNumber, ?string $position): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO players (team_id, first_name, last_name, jersey_number, position)
             VALUES (:team_id, :first_name, :last_name, :jersey_number, :position)'
        );
        $stmt->execute([
            'team_id' => $teamId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'jersey_number' => $jerseyNumber,
            'position' => $position,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $firstName, string $lastName, ?int $jerseyNumber, ?string $position): void
    {
        $stmt = $this->db->prepare(
            'UPDATE players
             SET first_name = :first_name,
                 last_name = :last_name,
                 jersey_number = :jersey_number,
                 position = :position
             WHERE id = :id'
        );
        $stmt->execute([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'jersey_number' => $jerseyNumber,
            'position' => $position,
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM players WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM players')->fetchColumn();
    }
}
