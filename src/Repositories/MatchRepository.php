<?php

class MatchRepository
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function findByLeagueId($leagueId)
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, ht.name AS home_team_name, at.name AS away_team_name
             FROM matches m
             INNER JOIN teams ht ON m.home_team_id = ht.id
             INNER JOIN teams at ON m.away_team_id = at.id
             WHERE m.league_id = :league_id
             ORDER BY m.round_number ASC, m.match_date ASC, m.id ASC'
        );
        $stmt->execute(['league_id' => $leagueId]);
        $rows = $stmt->fetchAll();

        $matches = [];
        foreach ($rows as $row) {
            $matches[] = new MatchGame($row);
        }

        return $matches;
    }
}
