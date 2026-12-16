<?php

declare(strict_types=1);

class SubscriptionPlan
{
    public int $id;
    public string $code;
    public string $name;
    public string $description;
    public float $pricePln;
    public int $durationDays;
    public int $maxLeagues;
    public int $maxTeamsPerLeague;
    public int $maxRefereesPerLeague;
    public string $featuresJson;
    public bool $isPopular;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->code = (string) ($data['code'] ?? '');
        $this->name = (string) ($data['name'] ?? '');
        $this->description = (string) ($data['description'] ?? '');
        $this->pricePln = (float) ($data['price_pln'] ?? 0);
        $this->durationDays = (int) ($data['duration_days'] ?? 30);
        $this->maxLeagues = (int) ($data['max_leagues'] ?? 1);
        $this->maxTeamsPerLeague = (int) ($data['max_teams_per_league'] ?? 12);
        $this->maxRefereesPerLeague = (int) ($data['max_referees_per_league'] ?? 3);
        $this->featuresJson = (string) ($data['features_json'] ?? '[]');
        $this->isPopular = (bool) ($data['is_popular'] ?? false);
    }

    /**
     * @return string[]
     */
    public function getFeatures(): array
    {
        $decoded = json_decode($this->featuresJson, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map(static fn($item): string => (string) $item, $decoded));
    }

    public static function formatLimit(int $value): string
    {
        return $value >= 999 ? 'Bez limitu' : (string) $value;
    }
}
