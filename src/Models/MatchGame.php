<?php

declare(strict_types=1);

class MatchGame
{
    public int $id;
    public int $leagueId;
    public int $roundNumber;
    public int $homeTeamId;
    public int $awayTeamId;
    public ?int $refereeId;
    public ?string $matchDate;
    public ?string $venue;
    public ?int $homeScore;
    public ?int $awayScore;
    public string $status;
    public string $protocolStatus;
    public ?string $disputeNote;
    public bool $verifiedByHome;
    public bool $verifiedByAway;

    public ?string $homeTeamName = null;
    public ?string $awayTeamName = null;
    public ?string $refereeName = null;
    public ?int $homeCoachId = null;
    public ?int $awayCoachId = null;
    public ?int $protocolUpdatedBy = null;
    public ?string $protocolUpdatedByName = null;
    public ?string $protocolUpdatedRole = null;
    public ?string $protocolUpdatedAt = null;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->leagueId = (int) ($data['league_id'] ?? 0);
        $this->roundNumber = (int) ($data['round_number'] ?? 1);
        $this->homeTeamId = (int) ($data['home_team_id'] ?? 0);
        $this->awayTeamId = (int) ($data['away_team_id'] ?? 0);
        $this->refereeId = isset($data['referee_id']) ? (int) $data['referee_id'] : null;
        $this->matchDate = isset($data['match_date']) ? (string) $data['match_date'] : null;
        $this->venue = isset($data['venue']) ? (string) $data['venue'] : null;
        $this->homeScore = isset($data['home_score']) ? (int) $data['home_score'] : null;
        $this->awayScore = isset($data['away_score']) ? (int) $data['away_score'] : null;
        $this->status = (string) ($data['status'] ?? 'scheduled');
        $this->protocolStatus = (string) ($data['protocol_status'] ?? 'none');
        $this->disputeNote = isset($data['dispute_note']) ? (string) $data['dispute_note'] : null;
        $this->verifiedByHome = (bool) ($data['verified_by_home'] ?? false);
        $this->verifiedByAway = (bool) ($data['verified_by_away'] ?? false);

        $this->homeTeamName = isset($data['home_team_name']) ? (string) $data['home_team_name'] : null;
        $this->awayTeamName = isset($data['away_team_name']) ? (string) $data['away_team_name'] : null;
        $this->refereeName = isset($data['referee_name']) ? (string) $data['referee_name'] : null;
        $this->homeCoachId = isset($data['home_coach_id']) ? (int) $data['home_coach_id'] : null;
        $this->awayCoachId = isset($data['away_coach_id']) ? (int) $data['away_coach_id'] : null;
        $this->protocolUpdatedBy = isset($data['protocol_updated_by']) ? (int) $data['protocol_updated_by'] : null;
        $this->protocolUpdatedByName = isset($data['protocol_updated_by_name']) ? (string) $data['protocol_updated_by_name'] : null;
        $this->protocolUpdatedRole = isset($data['protocol_updated_role']) ? (string) $data['protocol_updated_role'] : null;
        $this->protocolUpdatedAt = isset($data['protocol_updated_at']) ? (string) $data['protocol_updated_at'] : null;
    }

    public function getProtocolUpdatedRoleLabel(): ?string
    {
        return match ($this->protocolUpdatedRole) {
            'admin' => 'Administrator',
            'organizer' => 'Organizator',
            'referee' => 'Sędzia',
            default => null,
        };
    }

    public function getProtocolStatusLabel(): string
    {
        return match ($this->protocolStatus) {
            'submitted' => 'Do weryfikacji',
            'verified' => 'Zatwierdzony',
            'disputed' => 'Sporny',
            default => 'Brak protokołu',
        };
    }
}
