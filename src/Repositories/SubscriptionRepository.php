<?php

declare(strict_types=1);

class SubscriptionRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return SubscriptionPlan[]
     */
    public function findAllPlans(): array
    {
        $stmt = $this->db->query('SELECT * FROM subscription_plans ORDER BY price_pln ASC');
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new SubscriptionPlan($row), $rows);
    }

    public function findPlanById(int $id): ?SubscriptionPlan
    {
        $stmt = $this->db->prepare('SELECT * FROM subscription_plans WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? new SubscriptionPlan($row) : null;
    }

    public function findPlanByCode(string $code): ?SubscriptionPlan
    {
        $stmt = $this->db->prepare('SELECT * FROM subscription_plans WHERE code = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        $row = $stmt->fetch();

        return $row ? new SubscriptionPlan($row) : null;
    }

    public function findActiveByUserId(int $userId): ?UserSubscription
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            "SELECT *
             FROM user_subscriptions
             WHERE user_id = :user_id AND status = 'active' AND expires_at > :now_time
             ORDER BY id DESC
             LIMIT 1"
        );
        $stmt->execute([
            'user_id' => $userId,
            'now_time' => $now,
        ]);
        $row = $stmt->fetch();

        return $row ? new UserSubscription($row) : null;
    }

    /**
     * @return UserSubscription[]
     */
    public function findHistoryByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM user_subscriptions WHERE user_id = :user_id ORDER BY id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        $rows = $stmt->fetchAll();

        return array_map(fn(array $row) => new UserSubscription($row), $rows);
    }

    public function createSubscription(int $userId, SubscriptionPlan $plan, string $paymentMethod = 'card'): int
    {
        $cancelStmt = $this->db->prepare(
            "UPDATE user_subscriptions SET status = 'cancelled' WHERE user_id = :user_id AND status = 'active'"
        );
        $cancelStmt->execute(['user_id' => $userId]);

        $startsAt = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . $plan->durationDays . ' days'));

        $stmt = $this->db->prepare(
            "INSERT INTO user_subscriptions
                (user_id, plan_id, plan_code, plan_name, price_paid, max_leagues, max_teams_per_league, max_referees_per_league, payment_method, starts_at, expires_at, status)
             VALUES
                (:user_id, :plan_id, :plan_code, :plan_name, :price_paid, :max_leagues, :max_teams_per_league, :max_referees_per_league, :payment_method, :starts_at, :expires_at, 'active')"
        );
        $stmt->execute([
            'user_id' => $userId,
            'plan_id' => $plan->id,
            'plan_code' => $plan->code,
            'plan_name' => $plan->name,
            'price_paid' => $plan->pricePln,
            'max_leagues' => $plan->maxLeagues,
            'max_teams_per_league' => $plan->maxTeamsPerLeague,
            'max_referees_per_league' => $plan->maxRefereesPerLeague,
            'payment_method' => $paymentMethod,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function countActiveSubscriptions(): int
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM user_subscriptions WHERE status = 'active' AND expires_at > :now_time"
        );
        $stmt->execute(['now_time' => $now]);

        return (int) $stmt->fetchColumn();
    }

    public function getTotalRevenue(): float
    {
        return (float) $this->db->query('SELECT COALESCE(SUM(price_paid), 0) FROM user_subscriptions')->fetchColumn();
    }

    /**
     * @return array<int, UserSubscription>
     */
    public function findActiveSubscriptionsMap(): array
    {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->db->prepare(
            "SELECT * FROM user_subscriptions WHERE status = 'active' AND expires_at > :now_time ORDER BY id ASC"
        );
        $stmt->execute(['now_time' => $now]);
        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $sub = new UserSubscription($row);
            $map[$sub->userId] = $sub;
        }

        return $map;
    }
}
