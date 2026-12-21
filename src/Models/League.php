<?php

declare(strict_types=1);

class League
{
    public const DISCIPLINES = [
        'Piłka nożna',
        'Futsal / Piłka halowa',
        'Koszykówka',
        'Siatkówka',
        'Piłka ręczna',
        'Tenis stołowy',
        'Tenis ziemny',
        'Badminton',
        'Unihokej',
        'Hokej na lodzie',
        'Rugby',
    ];

    public int $id;
    public int $organizerId;
    public string $name;
    public string $discipline;
    public string $season;
    public int $pointsWin;
    public int $pointsDraw;
    public int $pointsLoss;
    public ?string $rules;
    public string $status;
    public bool $isPrivate;
    public ?string $iconPath;
    public string $createdAt;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->organizerId = (int) ($data['organizer_id'] ?? 0);
        $this->name = (string) ($data['name'] ?? '');
        $this->discipline = (string) ($data['discipline'] ?? 'Piłka nożna');
        $this->season = (string) ($data['season'] ?? '');
        $this->pointsWin = (int) ($data['points_win'] ?? 3);
        $this->pointsDraw = (int) ($data['points_draw'] ?? 1);
        $this->pointsLoss = (int) ($data['points_loss'] ?? 0);
        $this->rules = isset($data['rules']) ? (string) $data['rules'] : null;
        $this->status = (string) ($data['status'] ?? 'registration');
        $this->isPrivate = (bool) ($data['is_private'] ?? false);
        $rawIcon = isset($data['icon_path']) ? trim((string) $data['icon_path']) : '';
        $this->iconPath = $rawIcon !== '' ? $rawIcon : null;
        $this->createdAt = (string) ($data['created_at'] ?? '');
    }

    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'registration' => 'Rejestracja drużyn',
            'active' => 'W trakcie rozgrywek',
            'finished' => 'Zakończona',
            default => $this->status,
        };
    }
}
