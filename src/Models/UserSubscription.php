<?php

declare(strict_types=1);

class UserSubscription
{
    public int $id;
    public int $userId;
    public int $planId;
    public string $planCode;
    public string $planName;
    public float $pricePaid;
    public int $maxLeagues;
    public int $maxTeamsPerLeague;
    public int $maxRefereesPerLeague;
    public string $paymentMethod;
    public string $startsAt;
    public string $expiresAt;
    public string $status;
    public string $createdAt;

    public function __construct(array $data = [])
    {
        $this->id = (int) ($data['id'] ?? 0);
        $this->userId = (int) ($data['user_id'] ?? 0);
        $this->planId = (int) ($data['plan_id'] ?? 0);
        $this->planCode = (string) ($data['plan_code'] ?? '');
        $this->planName = (string) ($data['plan_name'] ?? '');
        $this->pricePaid = (float) ($data['price_paid'] ?? 0);
        $this->maxLeagues = (int) ($data['max_leagues'] ?? 1);
        $this->maxTeamsPerLeague = (int) ($data['max_teams_per_league'] ?? 12);
        $this->maxRefereesPerLeague = (int) ($data['max_referees_per_league'] ?? 3);
        $this->paymentMethod = (string) ($data['payment_method'] ?? 'card');
        $this->startsAt = (string) ($data['starts_at'] ?? '');
        $this->expiresAt = (string) ($data['expires_at'] ?? '');
        $this->status = (string) ($data['status'] ?? 'active');
        $this->createdAt = (string) ($data['created_at'] ?? '');
    }

    public function isCurrentlyActive(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        $expiresTs = strtotime($this->expiresAt);
        return $expiresTs !== false && $expiresTs > time();
    }

    public static function formatLimit(int $value): string
    {
        return $value >= 999 ? 'Bez limitu' : (string) $value;
    }
}
