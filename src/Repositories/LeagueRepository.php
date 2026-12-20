<?php

declare(strict_types=1);

class LeagueRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return League[]
     */
    public function findAll(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM leagues
             ORDER BY CASE status WHEN 'active' THEN 0 WHEN 'registration' THEN 1 ELSE 2 END, id DESC"
        );
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new League($row), $rows);
    }

    public function findById(int $id): ?League
    {
        $stmt = $this->db->prepare('SELECT * FROM leagues WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? new League($row) : null;
    }

    public function create(
        int $organizerId,
        string $name,
        string $discipline,
        string $season,
        int $pointsWin,
        int $pointsDraw,
        int $pointsLoss,
        ?string $rules = null,
        ?string $iconPath = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO leagues (organizer_id, name, discipline, season, points_win, points_draw, points_loss, rules, status, icon_path)
             VALUES (:organizer_id, :name, :discipline, :season, :points_win, :points_draw, :points_loss, :rules, :status, :icon_path)'
        );
        $stmt->execute([
            'organizer_id' => $organizerId,
            'name' => $name,
            'discipline' => $discipline,
            'season' => $season,
            'points_win' => $pointsWin,
            'points_draw' => $pointsDraw,
            'points_loss' => $pointsLoss,
            'rules' => $rules,
            'status' => 'registration',
            'icon_path' => $iconPath,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $name,
        string $discipline,
        string $season,
        int $pointsWin,
        int $pointsDraw,
        int $pointsLoss,
        ?string $rules,
        string $status,
        ?string $iconPath = null
    ): void {
        $stmt = $this->db->prepare(
            'UPDATE leagues
             SET name = :name,
                 discipline = :discipline,
                 season = :season,
                 points_win = :points_win,
                 points_draw = :points_draw,
                 points_loss = :points_loss,
                 rules = :rules,
                 status = :status,
                 icon_path = :icon_path
             WHERE id = :id'
        );
        $stmt->execute([
            'name' => $name,
            'discipline' => $discipline,
            'season' => $season,
            'points_win' => $pointsWin,
            'points_draw' => $pointsDraw,
            'points_loss' => $pointsLoss,
            'rules' => $rules,
            'status' => $status,
            'icon_path' => $iconPath,
            'id' => $id,
        ]);
    }

    public function updateStatus(int $leagueId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE leagues SET status = :status WHERE id = :id');
        $stmt->execute([
            'status' => $status,
            'id' => $leagueId,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM leagues WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM leagues')->fetchColumn();
    }

    /**
     * @return League[]
     */
    public function findByOrganizerId(int $organizerId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM leagues WHERE organizer_id = :organizer_id ORDER BY id DESC');
        $stmt->execute(['organizer_id' => $organizerId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new League($row), $rows);
    }

    public function countByOrganizerId(int $organizerId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM leagues WHERE organizer_id = :organizer_id');
        $stmt->execute(['organizer_id' => $organizerId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return int[]
     */
    public function findAllOrganizerUserIds(): array
    {
        $rows = $this->db->query('SELECT DISTINCT organizer_id FROM leagues')->fetchAll(PDO::FETCH_COLUMN);

        return array_map('intval', $rows);
    }

    /**
     * @return League[]
     */
    public function search(string $query): array
    {
        $q = trim($query);
        if ($q === '') {
            return $this->findAll();
        }

        $like = '%' . mb_strtolower($q) . '%';
        $stmt = $this->db->prepare(
            'SELECT * FROM leagues
             WHERE LOWER(name) LIKE :q1
                OR LOWER(discipline) LIKE :q2
                OR LOWER(season) LIKE :q3
             ORDER BY id DESC'
        );
        $stmt->execute([
            'q1' => $like,
            'q2' => $like,
            'q3' => $like,
        ]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new League($row), $rows);
    }

    /**
     * @return League[]
     */
    public function findLeaguesForProtocolUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT DISTINCT l.*
             FROM leagues l
             WHERE l.organizer_id = :u1
                OR EXISTS (
                    SELECT 1 FROM league_referees lr
                    WHERE lr.league_id = l.id AND lr.user_id = :u2
                )
                OR EXISTS (
                    SELECT 1 FROM teams t
                    WHERE t.league_id = l.id AND t.coach_id = :u3
                )
             ORDER BY l.id DESC'
        );
        $stmt->execute([
            'u1' => $userId,
            'u2' => $userId,
            'u3' => $userId,
        ]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new League($row), $rows);
    }
}
