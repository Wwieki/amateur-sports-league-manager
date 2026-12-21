<?php

declare(strict_types=1);

class MatchRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return MatchGame[]
     */
    public function findByLeagueId(int $leagueId, ?int $roundNumber = null, ?int $teamId = null): array
    {
        $sql = 'SELECT m.*,
                       ht.name AS home_team_name,
                       at.name AS away_team_name,
                       ht.coach_id AS home_coach_id,
                       at.coach_id AS away_coach_id,
                       r.full_name AS referee_name,
                       pe.full_name AS protocol_updated_by_name
                FROM matches m
                INNER JOIN teams ht ON m.home_team_id = ht.id
                INNER JOIN teams at ON m.away_team_id = at.id
                LEFT JOIN users r ON m.referee_id = r.id
                LEFT JOIN users pe ON m.protocol_updated_by = pe.id
                WHERE m.league_id = :league_id';
        $params = ['league_id' => $leagueId];

        if ($roundNumber !== null && $roundNumber > 0) {
            $sql .= ' AND m.round_number = :round_number';
            $params['round_number'] = $roundNumber;
        }
        if ($teamId !== null && $teamId > 0) {
            $sql .= ' AND (m.home_team_id = :team_id_home OR m.away_team_id = :team_id_away)';
            $params['team_id_home'] = $teamId;
            $params['team_id_away'] = $teamId;
        }

        $sql .= ' ORDER BY m.round_number ASC, m.match_date ASC, m.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new MatchGame($row), $rows);
    }

    /**
     * @return MatchGame[]
     */
    public function findByRefereeId(int $refereeId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*,
                    ht.name AS home_team_name,
                    at.name AS away_team_name,
                    ht.coach_id AS home_coach_id,
                    at.coach_id AS away_coach_id,
                    r.full_name AS referee_name,
                    pe.full_name AS protocol_updated_by_name
             FROM matches m
             INNER JOIN teams ht ON m.home_team_id = ht.id
             INNER JOIN teams at ON m.away_team_id = at.id
             LEFT JOIN users r ON m.referee_id = r.id
             LEFT JOIN users pe ON m.protocol_updated_by = pe.id
             WHERE m.referee_id = :referee_id
             ORDER BY m.round_number ASC, m.match_date ASC, m.id ASC'
        );
        $stmt->execute(['referee_id' => $refereeId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new MatchGame($row), $rows);
    }

    /**
     * @return MatchGame[]
     */
    public function findDisputed(?int $leagueId = null): array
    {
        $sql = 'SELECT m.*,
                       ht.name AS home_team_name,
                       at.name AS away_team_name,
                       ht.coach_id AS home_coach_id,
                       at.coach_id AS away_coach_id,
                       r.full_name AS referee_name,
                       pe.full_name AS protocol_updated_by_name
                FROM matches m
                INNER JOIN teams ht ON m.home_team_id = ht.id
                INNER JOIN teams at ON m.away_team_id = at.id
                LEFT JOIN users r ON m.referee_id = r.id
                LEFT JOIN users pe ON m.protocol_updated_by = pe.id
                WHERE m.protocol_status = \'disputed\'';
        $params = [];

        if ($leagueId !== null) {
            $sql .= ' AND m.league_id = :league_id';
            $params['league_id'] = $leagueId;
        }

        $sql .= ' ORDER BY m.round_number ASC, m.id ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new MatchGame($row), $rows);
    }

    /**
     * @param int[] $leagueIds
     * @return MatchGame[]
     */
    public function findDisputedByLeagueIds(array $leagueIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $leagueIds), static fn(int $id): bool => $id > 0)));
        if (count($ids) === 0) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = 'SELECT m.*,
                       ht.name AS home_team_name,
                       at.name AS away_team_name,
                       ht.coach_id AS home_coach_id,
                       at.coach_id AS away_coach_id,
                       r.full_name AS referee_name,
                       pe.full_name AS protocol_updated_by_name
                FROM matches m
                INNER JOIN teams ht ON m.home_team_id = ht.id
                INNER JOIN teams at ON m.away_team_id = at.id
                LEFT JOIN users r ON m.referee_id = r.id
                LEFT JOIN users pe ON m.protocol_updated_by = pe.id
                WHERE m.protocol_status = \'disputed\'
                  AND m.league_id IN (' . $placeholders . ')
                ORDER BY m.round_number ASC, m.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new MatchGame($row), $rows);
    }

    public function findById(int $id): ?MatchGame
    {
        $stmt = $this->db->prepare(
            'SELECT m.*,
                    ht.name AS home_team_name,
                    at.name AS away_team_name,
                    ht.coach_id AS home_coach_id,
                    at.coach_id AS away_coach_id,
                    r.full_name AS referee_name,
                    pe.full_name AS protocol_updated_by_name
             FROM matches m
             INNER JOIN teams ht ON m.home_team_id = ht.id
             INNER JOIN teams at ON m.away_team_id = at.id
             LEFT JOIN users r ON m.referee_id = r.id
             LEFT JOIN users pe ON m.protocol_updated_by = pe.id
             WHERE m.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? new MatchGame($row) : null;
    }

    public function create(
        int $leagueId,
        int $roundNumber,
        int $homeTeamId,
        int $awayTeamId,
        ?string $matchDate = null,
        ?string $venue = null,
        ?int $refereeId = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO matches (league_id, round_number, home_team_id, away_team_id, referee_id, match_date, venue, status, protocol_status)
             VALUES (:league_id, :round_number, :home_team_id, :away_team_id, :referee_id, :match_date, :venue, :status, :protocol_status)'
        );
        $stmt->execute([
            'league_id' => $leagueId,
            'round_number' => $roundNumber,
            'home_team_id' => $homeTeamId,
            'away_team_id' => $awayTeamId,
            'referee_id' => $refereeId,
            'match_date' => $matchDate,
            'venue' => $venue,
            'status' => 'scheduled',
            'protocol_status' => 'none',
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function updateDetails(int $matchId, ?string $matchDate, ?string $venue, ?int $refereeId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE matches
             SET match_date = :match_date,
                 venue = :venue,
                 referee_id = :referee_id
             WHERE id = :id'
        );
        $stmt->execute([
            'match_date' => $matchDate,
            'venue' => $venue,
            'referee_id' => $refereeId,
            'id' => $matchId,
        ]);
    }

    public function updateScore(int $matchId, int $homeScore, int $awayScore, ?int $refereeId = null): void
    {
        $stmt = $this->db->prepare(
            'UPDATE matches
             SET home_score = :home_score,
                 away_score = :away_score,
                 referee_id = COALESCE(:referee_id, referee_id),
                 status = :status,
                 protocol_status = :protocol_status,
                 verified_by_home = 0,
                 verified_by_away = 0,
                 dispute_note = NULL
             WHERE id = :id'
        );
        $stmt->execute([
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'referee_id' => $refereeId,
            'status' => 'finished',
            'protocol_status' => 'submitted',
            'id' => $matchId,
        ]);
    }

    public function recordProtocolEdit(
        int $matchId,
        int $editorUserId,
        string $editorRole,
        bool $resetVerificationIfVerified = false
    ): void {
        if ($resetVerificationIfVerified) {
            $sql = 'UPDATE matches
                    SET protocol_updated_by = :editor_id,
                        protocol_updated_role = :editor_role,
                        protocol_updated_at = :updated_at,
                        verified_by_home = CASE WHEN status = \'finished\' AND protocol_status IN (\'verified\', \'submitted\') THEN 0 ELSE verified_by_home END,
                        verified_by_away = CASE WHEN status = \'finished\' AND protocol_status IN (\'verified\', \'submitted\') THEN 0 ELSE verified_by_away END,
                        protocol_status = CASE WHEN protocol_status = \'verified\' THEN \'submitted\' ELSE protocol_status END
                    WHERE id = :id';
        } else {
            $sql = 'UPDATE matches
                    SET protocol_updated_by = :editor_id,
                        protocol_updated_role = :editor_role,
                        protocol_updated_at = :updated_at
                    WHERE id = :id';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'editor_id' => $editorUserId,
            'editor_role' => $editorRole,
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $matchId,
        ]);
    }

    public function syncScoreFromEvents(int $matchId, int $homeScore, int $awayScore): void
    {
        $stmt = $this->db->prepare(
            'UPDATE matches
             SET home_score = :home_score,
                 away_score = :away_score,
                 protocol_status = CASE WHEN protocol_status = \'verified\' THEN \'submitted\' ELSE protocol_status END,
                 verified_by_home = CASE WHEN status = \'finished\' THEN 0 ELSE verified_by_home END,
                 verified_by_away = CASE WHEN status = \'finished\' THEN 0 ELSE verified_by_away END
             WHERE id = :id'
        );
        $stmt->execute([
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'id' => $matchId,
        ]);
    }

    /**
     * @return array{home: int, away: int}
     */
    public function getGoalCountsByMatchId(int $matchId, int $homeTeamId, int $awayTeamId): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                COALESCE(SUM(CASE WHEN p.team_id = :home_team_id THEN 1 ELSE 0 END), 0) AS home_goals,
                COALESCE(SUM(CASE WHEN p.team_id = :away_team_id THEN 1 ELSE 0 END), 0) AS away_goals
             FROM match_events me
             INNER JOIN players p ON me.player_id = p.id
             WHERE me.match_id = :match_id
               AND me.event_type = \'goal\''
        );
        $stmt->execute([
            'home_team_id' => $homeTeamId,
            'away_team_id' => $awayTeamId,
            'match_id' => $matchId,
        ]);
        $row = $stmt->fetch();

        return [
            'home' => (int) ($row['home_goals'] ?? 0),
            'away' => (int) ($row['away_goals'] ?? 0),
        ];
    }

    public function verifyProtocolByCoach(int $matchId, string $side): void
    {
        if ($side === 'home') {
            $sql = 'UPDATE matches
                    SET verified_by_home = 1,
                        protocol_status = CASE
                            WHEN protocol_status = \'submitted\' AND verified_by_away = 1 THEN \'verified\'
                            ELSE protocol_status
                        END
                    WHERE id = :id';
        } else {
            $sql = 'UPDATE matches
                    SET verified_by_away = 1,
                        protocol_status = CASE
                            WHEN protocol_status = \'submitted\' AND verified_by_home = 1 THEN \'verified\'
                            ELSE protocol_status
                        END
                    WHERE id = :id';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $matchId]);
    }

    public function disputeProtocol(int $matchId, string $note): void
    {
        $stmt = $this->db->prepare(
            'UPDATE matches
             SET protocol_status = \'disputed\',
                 dispute_note = :note
             WHERE id = :id'
        );
        $stmt->execute([
            'note' => $note,
            'id' => $matchId,
        ]);
    }

    public function resolveDispute(int $matchId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE matches
             SET protocol_status = \'verified\',
                 dispute_note = NULL,
                 verified_by_home = 1,
                 verified_by_away = 1
             WHERE id = :id'
        );
        $stmt->execute(['id' => $matchId]);
    }

    public function delete(int $matchId): void
    {
        $stmt = $this->db->prepare('DELETE FROM matches WHERE id = :id');
        $stmt->execute(['id' => $matchId]);
    }

    public function deleteByLeagueId(int $leagueId): void
    {
        $stmt = $this->db->prepare('DELETE FROM matches WHERE league_id = :league_id');
        $stmt->execute(['league_id' => $leagueId]);
    }

    public function addEvent(int $matchId, int $playerId, string $eventType, ?int $minute = null): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO match_events (match_id, player_id, event_type, minute)
             VALUES (:match_id, :player_id, :event_type, :minute)'
        );
        $stmt->execute([
            'match_id' => $matchId,
            'player_id' => $playerId,
            'event_type' => $eventType,
            'minute' => $minute,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findEventById(int $eventId): ?MatchEvent
    {
        $stmt = $this->db->prepare('SELECT * FROM match_events WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $eventId]);
        $row = $stmt->fetch();

        return $row ? new MatchEvent($row) : null;
    }

    public function updateEvent(int $eventId, int $playerId, string $eventType, ?int $minute = null): void
    {
        $stmt = $this->db->prepare(
            'UPDATE match_events
             SET player_id = :player_id,
                 event_type = :event_type,
                 minute = :minute
             WHERE id = :id'
        );
        $stmt->execute([
            'player_id' => $playerId,
            'event_type' => $eventType,
            'minute' => $minute,
            'id' => $eventId,
        ]);
    }

    public function deleteEvent(int $eventId): void
    {
        $stmt = $this->db->prepare('DELETE FROM match_events WHERE id = :id');
        $stmt->execute(['id' => $eventId]);
    }

    /**
     * @return MatchEvent[]
     */
    public function getEventsByMatchId(int $matchId): array
    {
        $stmt = $this->db->prepare(
            'SELECT me.*, CONCAT(p.first_name, \' \', p.last_name) AS player_name, t.name AS team_name, p.team_id AS team_id
             FROM match_events me
             INNER JOIN players p ON me.player_id = p.id
             INNER JOIN teams t ON p.team_id = t.id
             WHERE me.match_id = :match_id
             ORDER BY me.minute ASC, me.id ASC'
        );
        $stmt->execute(['match_id' => $matchId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new MatchEvent($row), $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getPlayerStatsByLeagueId(int $leagueId, string $sortBy = 'goals', int $limit = 20): array
    {
        $orderClause = match ($sortBy) {
            'assists' => 'assists DESC, goals DESC, player_name ASC',
            'cards' => 'red_cards DESC, yellow_cards DESC, goals DESC, player_name ASC',
            default => 'goals DESC, assists DESC, yellow_cards ASC, player_name ASC',
        };

        $sql = 'SELECT p.id AS player_id,
                       CONCAT(p.first_name, \' \', p.last_name) AS player_name,
                       t.name AS team_name,
                       (SELECT COUNT(*)
                        FROM matches fm
                        WHERE fm.league_id = :league_id_sub
                          AND fm.status = \'finished\'
                          AND (fm.home_team_id = t.id OR fm.away_team_id = t.id)) AS matches_played,
                       SUM(CASE WHEN me.event_type = \'goal\' THEN 1 ELSE 0 END) AS goals,
                       SUM(CASE WHEN me.event_type = \'assist\' THEN 1 ELSE 0 END) AS assists,
                       SUM(CASE WHEN me.event_type = \'yellow_card\' THEN 1 ELSE 0 END) AS yellow_cards,
                       SUM(CASE WHEN me.event_type = \'red_card\' THEN 1 ELSE 0 END) AS red_cards
                FROM match_events me
                INNER JOIN matches m ON me.match_id = m.id
                INNER JOIN players p ON me.player_id = p.id
                INNER JOIN teams t ON p.team_id = t.id
                WHERE m.league_id = :league_id
                  AND m.status = \'finished\'
                GROUP BY p.id, p.first_name, p.last_name, t.id, t.name
                HAVING goals > 0 OR assists > 0 OR yellow_cards > 0 OR red_cards > 0
                ORDER BY ' . $orderClause . '
                LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':league_id_sub', $leagueId, PDO::PARAM_INT);
        $stmt->bindValue(':league_id', $leagueId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM matches')->fetchColumn();
    }

    public function countDisputed(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM matches WHERE protocol_status = \'disputed\'')->fetchColumn();
    }
}
