<?php

declare(strict_types=1);

class LeagueCoachRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int, array{user: User, assigned_at: string}>
     */
    public function findCoachesByLeagueId(int $leagueId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, lc.created_at AS assigned_at
             FROM league_coaches lc
             INNER JOIN users u ON lc.user_id = u.id
             WHERE lc.league_id = :league_id
             ORDER BY u.last_name ASC, u.first_name ASC, u.full_name ASC'
        );
        $stmt->execute(['league_id' => $leagueId]);
        $rows = $stmt->fetchAll();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'user' => new User($row),
                'assigned_at' => (string) ($row['assigned_at'] ?? ''),
            ];
        }

        return $result;
    }

    /**
     * @return User[]
     */
    public function findCoachUsersByLeagueId(int $leagueId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*
             FROM league_coaches lc
             INNER JOIN users u ON lc.user_id = u.id
             WHERE lc.league_id = :league_id AND u.is_active = 1
             ORDER BY u.last_name ASC, u.first_name ASC, u.full_name ASC'
        );
        $stmt->execute(['league_id' => $leagueId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new User($row), $rows);
    }

    /**
     * @return League[]
     */
    public function findLeaguesByCoachId(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.*
             FROM leagues l
             INNER JOIN league_coaches lc ON lc.league_id = l.id
             WHERE lc.user_id = :user_id
             ORDER BY l.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new League($row), $rows);
    }

    public function isCoachForLeague(int $leagueId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM league_coaches WHERE league_id = :league_id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'user_id' => $userId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function countByLeagueId(int $leagueId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM league_coaches WHERE league_id = :league_id');
        $stmt->execute(['league_id' => $leagueId]);

        return (int) $stmt->fetchColumn();
    }

    public function assign(int $leagueId, int $userId, ?int $assignedBy = null): bool
    {
        if ($this->isCoachForLeague($leagueId, $userId)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO league_coaches (league_id, user_id, assigned_by)
             VALUES (:league_id, :user_id, :assigned_by)'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'user_id' => $userId,
            'assigned_by' => $assignedBy,
        ]);

        return true;
    }

    public function remove(int $leagueId, int $userId): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM league_coaches WHERE league_id = :league_id AND user_id = :user_id'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'user_id' => $userId,
        ]);

        $clearTeams = $this->db->prepare(
            'UPDATE teams
             SET coach_id = NULL
             WHERE league_id = :league_id AND coach_id = :user_id'
        );
        $clearTeams->execute([
            'league_id' => $leagueId,
            'user_id' => $userId,
        ]);
    }
}
