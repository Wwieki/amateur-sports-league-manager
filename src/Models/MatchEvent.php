<?php

declare(strict_types=1);

class MatchEvent
{
    public int $id;
    public int $matchId;
    public int $playerId;
    public string $eventType;
    public ?int $minute;

    public ?string $playerName = null;
    public ?string $teamName = null;
    public ?int $teamId = null;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->matchId = (int) ($data['match_id'] ?? 0);
        $this->playerId = (int) ($data['player_id'] ?? 0);
        $this->eventType = (string) ($data['event_type'] ?? 'goal');
        $this->minute = isset($data['minute']) ? (int) $data['minute'] : null;
        $this->playerName = isset($data['player_name']) ? (string) $data['player_name'] : null;
        $this->teamName = isset($data['team_name']) ? (string) $data['team_name'] : null;
        $this->teamId = isset($data['team_id']) ? (int) $data['team_id'] : null;
    }

    public function getEventLabel(): string
    {
        return match ($this->eventType) {
            'goal' => 'Bramka',
            'assist' => 'Asysta',
            'yellow_card' => 'Żółta kartka',
            'red_card' => 'Czerwona kartka',
            default => $this->eventType,
        };
    }
}
