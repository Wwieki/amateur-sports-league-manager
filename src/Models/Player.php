<?php

declare(strict_types=1);

class Player
{
    public int $id;
    public int $teamId;
    public string $firstName;
    public string $lastName;
    public ?int $jerseyNumber;
    public ?string $position;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->teamId = (int) ($data['team_id'] ?? 0);
        $this->firstName = (string) ($data['first_name'] ?? '');
        $this->lastName = (string) ($data['last_name'] ?? '');
        $this->jerseyNumber = isset($data['jersey_number']) ? (int) $data['jersey_number'] : null;
        $this->position = isset($data['position']) ? (string) $data['position'] : null;
    }

    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }
}
