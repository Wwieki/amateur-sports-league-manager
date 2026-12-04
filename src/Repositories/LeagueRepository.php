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
        $stmt = $this->db->query('SELECT * FROM leagues ORDER BY id DESC');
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
        ?string $rules = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO leagues (organizer_id, name, discipline, season, points_win, points_draw, points_loss, rules, status)
             VALUES (:organizer_id, :name, :discipline, :season, :points_win, :points_draw, :points_loss, :rules, :status)'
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
        string $status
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
                 status = :status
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
}
