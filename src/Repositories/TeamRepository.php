<?php

declare(strict_types=1);

class TeamRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return Team[]
     */
    public function findByLeagueId(int $leagueId, bool $onlyApproved = false): array
    {
        $sql = 'SELECT t.*, u.full_name AS coach_name
                FROM teams t
                LEFT JOIN users u ON t.coach_id = u.id
                WHERE t.league_id = :league_id';
        if ($onlyApproved) {
            $sql .= ' AND t.is_approved = 1';
        }
        $sql .= ' ORDER BY t.is_approved DESC, t.name ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['league_id' => $leagueId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new Team($row), $rows);
    }

    /**
     * @return Team[]
     */
    public function findByCoachId(int $coachId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM teams WHERE coach_id = :coach_id ORDER BY name ASC');
        $stmt->execute(['coach_id' => $coachId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new Team($row), $rows);
    }

    public function findById(int $id): ?Team
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, u.full_name AS coach_name
             FROM teams t
             LEFT JOIN users u ON t.coach_id = u.id
             WHERE t.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? new Team($row) : null;
    }

    public function create(int $leagueId, ?int $coachId, string $name, bool $isApproved = false): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO teams (league_id, coach_id, name, is_approved) VALUES (:league_id, :coach_id, :name, :is_approved)'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'coach_id' => $coachId,
            'name' => $name,
            'is_approved' => $isApproved ? 1 : 0,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateName(int $id, string $name): void
    {
        $stmt = $this->db->prepare('UPDATE teams SET name = :name WHERE id = :id');
        $stmt->execute([
            'name' => $name,
            'id' => $id,
        ]);
    }

    public function updateCoach(int $id, ?int $coachId): void
    {
        $stmt = $this->db->prepare('UPDATE teams SET coach_id = :coach_id WHERE id = :id');
        $stmt->execute([
            'coach_id' => $coachId,
            'id' => $id,
        ]);
    }

    public function setApproval(int $id, bool $isApproved): void
    {
        $stmt = $this->db->prepare('UPDATE teams SET is_approved = :is_approved WHERE id = :id');
        $stmt->execute([
            'is_approved' => $isApproved ? 1 : 0,
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM teams WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM teams')->fetchColumn();
    }

    public function countPendingApproval(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM teams WHERE is_approved = 0')->fetchColumn();
    }

    public function countByLeagueId(int $leagueId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM teams WHERE league_id = :league_id');
        $stmt->execute(['league_id' => $leagueId]);

        return (int) $stmt->fetchColumn();
    }

    public function findByLeagueIdAndName(int $leagueId, string $name): ?Team
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM teams WHERE league_id = :league_id AND LOWER(name) = LOWER(:name) LIMIT 1'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'name' => trim($name),
        ]);
        $row = $stmt->fetch();

        return $row ? new Team($row) : null;
    }

    public function findByLeagueIdAndCoachId(int $leagueId, int $coachId, ?int $excludeTeamId = null): ?Team
    {
        $sql = 'SELECT t.*, u.full_name AS coach_name
                FROM teams t
                LEFT JOIN users u ON t.coach_id = u.id
                WHERE t.league_id = :league_id AND t.coach_id = :coach_id';
        $params = [
            'league_id' => $leagueId,
            'coach_id' => $coachId,
        ];
        if ($excludeTeamId !== null) {
            $sql .= ' AND t.id <> :exclude_id';
            $params['exclude_id'] = $excludeTeamId;
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ? new Team($row) : null;
    }

    /**
     * @return array<int, Team>
     */
    public function findCoachTeamMapByLeagueId(int $leagueId): array
    {
        $map = [];
        foreach ($this->findByLeagueId($leagueId, false) as $team) {
            if ($team->coachId !== null) {
                $map[$team->coachId] = $team;
            }
        }

        return $map;
    }
}
