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
        ?string $iconPath = null,
        bool $isPrivate = false
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO leagues (organizer_id, name, discipline, season, points_win, points_draw, points_loss, rules, status, is_private, icon_path)
             VALUES (:organizer_id, :name, :discipline, :season, :points_win, :points_draw, :points_loss, :rules, :status, :is_private, :icon_path)'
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
            'is_private' => $isPrivate ? 1 : 0,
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
        ?string $iconPath = null,
        bool $isPrivate = false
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
                 is_private = :is_private,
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
            'is_private' => $isPrivate ? 1 : 0,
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

    public function canUserViewLeague(League $league, ?User $user): bool
    {
        if (!$league->isPrivate) {
            return true;
        }
        if ($user === null) {
            return false;
        }
        if ($user->isAdmin() || $league->organizerId === $user->id) {
            return true;
        }

        $stmt = $this->db->prepare(
            'SELECT 1
             FROM leagues l
             WHERE l.id = :league_id
               AND (
                   EXISTS (SELECT 1 FROM league_referees lr WHERE lr.league_id = l.id AND lr.user_id = :u1)
                   OR EXISTS (SELECT 1 FROM league_coaches lc WHERE lc.league_id = l.id AND lc.user_id = :u2)
                   OR EXISTS (SELECT 1 FROM teams t WHERE t.league_id = l.id AND t.coach_id = :u3)
               )
             LIMIT 1'
        );
        $stmt->execute([
            'league_id' => $league->id,
            'u1' => $user->id,
            'u2' => $user->id,
            'u3' => $user->id,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return League[]
     */
    public function findVisibleForUser(?User $user): array
    {
        if ($user !== null && $user->isAdmin()) {
            return $this->findAll();
        }

        if ($user === null) {
            $stmt = $this->db->query(
                "SELECT * FROM leagues
                 WHERE is_private = 0
                 ORDER BY CASE status WHEN 'active' THEN 0 WHEN 'registration' THEN 1 ELSE 2 END, id DESC"
            );
            $rows = $stmt->fetchAll();

            return array_map(fn(array $row) => new League($row), $rows);
        }

        $stmt = $this->db->prepare(
            "SELECT DISTINCT l.*
             FROM leagues l
             WHERE l.is_private = 0
                OR l.organizer_id = :u1
                OR EXISTS (SELECT 1 FROM league_referees lr WHERE lr.league_id = l.id AND lr.user_id = :u2)
                OR EXISTS (SELECT 1 FROM league_coaches lc WHERE lc.league_id = l.id AND lc.user_id = :u3)
                OR EXISTS (SELECT 1 FROM teams t WHERE t.league_id = l.id AND t.coach_id = :u4)
             ORDER BY CASE l.status WHEN 'active' THEN 0 WHEN 'registration' THEN 1 ELSE 2 END, l.id DESC"
        );
        $stmt->execute([
            'u1' => $user->id,
            'u2' => $user->id,
            'u3' => $user->id,
            'u4' => $user->id,
        ]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new League($row), $rows);
    }

    /**
     * @return League[]
     */
    public function searchVisibleForUser(string $query, ?User $user): array
    {
        $q = trim($query);
        if ($q === '') {
            return $this->findVisibleForUser($user);
        }

        $like = '%' . mb_strtolower($q) . '%';

        if ($user !== null && $user->isAdmin()) {
            return $this->search($q);
        }

        if ($user === null) {
            $stmt = $this->db->prepare(
                'SELECT * FROM leagues
                 WHERE is_private = 0
                   AND (LOWER(name) LIKE :q1 OR LOWER(discipline) LIKE :q2 OR LOWER(season) LIKE :q3)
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

        $stmt = $this->db->prepare(
            'SELECT DISTINCT l.*
             FROM leagues l
             WHERE (
                    l.is_private = 0
                    OR l.organizer_id = :u1
                    OR EXISTS (SELECT 1 FROM league_referees lr WHERE lr.league_id = l.id AND lr.user_id = :u2)
                    OR EXISTS (SELECT 1 FROM league_coaches lc WHERE lc.league_id = l.id AND lc.user_id = :u3)
                    OR EXISTS (SELECT 1 FROM teams t WHERE t.league_id = l.id AND t.coach_id = :u4)
                   )
               AND (LOWER(l.name) LIKE :q1 OR LOWER(l.discipline) LIKE :q2 OR LOWER(l.season) LIKE :q3)
             ORDER BY l.id DESC'
        );
        $stmt->execute([
            'u1' => $user->id,
            'u2' => $user->id,
            'u3' => $user->id,
            'u4' => $user->id,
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
