<?php

declare(strict_types=1);

class Team
{
    public int $id;
    public int $leagueId;
    public ?int $coachId;
    public string $name;
    public bool $isApproved;
    public string $createdAt;
    public ?string $coachName = null;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->leagueId = (int) ($data['league_id'] ?? 0);
        $this->coachId = isset($data['coach_id']) ? (int) $data['coach_id'] : null;
        $this->name = (string) ($data['name'] ?? '');
        $this->isApproved = (bool) ($data['is_approved'] ?? false);
        $this->createdAt = (string) ($data['created_at'] ?? '');
        $this->coachName = isset($data['coach_name']) ? (string) $data['coach_name'] : null;
    }
}
