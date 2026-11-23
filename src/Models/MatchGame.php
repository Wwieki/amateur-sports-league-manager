<?php

class MatchGame
{
    public $id;
    public $leagueId;
    public $roundNumber;
    public $homeTeamId;
    public $awayTeamId;
    public $refereeId;
    public $matchDate;
    public $venue;
    public $homeScore;
    public $awayScore;
    public $status;
    public $homeTeamName;
    public $awayTeamName;

    public function __construct($data = [])
    {
        $this->id = isset($data['id']) ? (int) $data['id'] : 0;
        $this->leagueId = isset($data['league_id']) ? (int) $data['league_id'] : 0;
        $this->roundNumber = isset($data['round_number']) ? (int) $data['round_number'] : 1;
        $this->homeTeamId = isset($data['home_team_id']) ? (int) $data['home_team_id'] : 0;
        $this->awayTeamId = isset($data['away_team_id']) ? (int) $data['away_team_id'] : 0;
        $this->refereeId = isset($data['referee_id']) ? (int) $data['referee_id'] : null;
        $this->matchDate = isset($data['match_date']) ? $data['match_date'] : null;
        $this->venue = isset($data['venue']) ? $data['venue'] : null;
        $this->homeScore = isset($data['home_score']) ? (int) $data['home_score'] : null;
        $this->awayScore = isset($data['away_score']) ? (int) $data['away_score'] : null;
        $this->status = isset($data['status']) ? $data['status'] : 'scheduled';
        $this->homeTeamName = isset($data['home_team_name']) ? $data['home_team_name'] : null;
        $this->awayTeamName = isset($data['away_team_name']) ? $data['away_team_name'] : null;
    }
}
