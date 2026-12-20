<?php

declare(strict_types=1);

class LeagueRefereeRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int, array{user: User, assigned_at: string}>
     */
    public function findRefereesByLeagueId(int $leagueId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, lr.created_at AS assigned_at
             FROM league_referees lr
             INNER JOIN users u ON lr.user_id = u.id
             WHERE lr.league_id = :league_id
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
    public function findRefereeUsersByLeagueId(int $leagueId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*
             FROM league_referees lr
             INNER JOIN users u ON lr.user_id = u.id
             WHERE lr.league_id = :league_id AND u.is_active = 1
             ORDER BY u.last_name ASC, u.first_name ASC, u.full_name ASC'
        );
        $stmt->execute(['league_id' => $leagueId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new User($row), $rows);
    }

    /**
     * @return League[]
     */
    public function findLeaguesByRefereeId(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.*
             FROM leagues l
             INNER JOIN league_referees lr ON lr.league_id = l.id
             WHERE lr.user_id = :user_id
             ORDER BY l.id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new League($row), $rows);
    }

    public function isRefereeForLeague(int $leagueId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM league_referees WHERE league_id = :league_id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'user_id' => $userId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function isRefereeInAnyLeague(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM league_referees WHERE user_id = :user_id LIMIT 1');
        $stmt->execute(['user_id' => $userId]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return int[]
     */
    public function findAllRefereeUserIds(): array
    {
        $rows = $this->db->query('SELECT DISTINCT user_id FROM league_referees')->fetchAll(PDO::FETCH_COLUMN);

        return array_map('intval', $rows);
    }

    public function countByLeagueId(int $leagueId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM league_referees WHERE league_id = :league_id');
        $stmt->execute(['league_id' => $leagueId]);

        return (int) $stmt->fetchColumn();
    }

    public function assign(int $leagueId, int $userId, ?int $assignedBy = null): bool
    {
        if ($this->isRefereeForLeague($leagueId, $userId)) {
            return false;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO league_referees (league_id, user_id, assigned_by)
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
            'DELETE FROM league_referees WHERE league_id = :league_id AND user_id = :user_id'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'user_id' => $userId,
        ]);

        $clearMatches = $this->db->prepare(
            "UPDATE matches
             SET referee_id = NULL
             WHERE league_id = :league_id AND referee_id = :user_id AND status = 'scheduled'"
        );
        $clearMatches->execute([
            'league_id' => $leagueId,
            'user_id' => $userId,
        ]);
    }
}
