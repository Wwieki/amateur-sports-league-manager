<?php

declare(strict_types=1);

class SchemaMigrationService
{
    public static function ensureSchema(PDO $pdo): void
    {
        $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver !== 'mysql') {
            return;
        }

        $hasFirstName = (bool) $pdo->query("SHOW COLUMNS FROM users LIKE 'first_name'")->fetch();
        if (!$hasFirstName) {
            $pdo->exec("
                ALTER TABLE users
                ADD COLUMN first_name VARCHAR(80) NOT NULL DEFAULT '' AFTER password_hash,
                ADD COLUMN last_name VARCHAR(80) NOT NULL DEFAULT '' AFTER first_name,
                MODIFY COLUMN role ENUM('admin', 'user', 'organizer', 'coach', 'referee') NOT NULL DEFAULT 'user'
            ");

            $pdo->exec("
                UPDATE users
                SET first_name = TRIM(SUBSTRING_INDEX(full_name, ' ', 1)),
                    last_name = CASE
                        WHEN LOCATE(' ', TRIM(full_name)) > 0
                            THEN TRIM(SUBSTRING(TRIM(full_name), LOCATE(' ', TRIM(full_name)) + 1))
                        ELSE ''
                    END
                WHERE first_name = '' AND full_name <> ''
            ");
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS subscription_plans (
                id INT AUTO_INCREMENT PRIMARY KEY,
                code VARCHAR(50) NOT NULL UNIQUE,
                name VARCHAR(100) NOT NULL,
                description TEXT NOT NULL,
                price_pln DECIMAL(10,2) NOT NULL,
                duration_days INT NOT NULL,
                max_leagues INT NOT NULL,
                max_teams_per_league INT NOT NULL,
                max_referees_per_league INT NOT NULL,
                features_json TEXT NOT NULL,
                is_popular TINYINT(1) NOT NULL DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS user_subscriptions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                plan_id INT NOT NULL,
                plan_code VARCHAR(50) NOT NULL,
                plan_name VARCHAR(100) NOT NULL,
                price_paid DECIMAL(10,2) NOT NULL,
                max_leagues INT NOT NULL,
                max_teams_per_league INT NOT NULL,
                max_referees_per_league INT NOT NULL,
                payment_method VARCHAR(40) NOT NULL DEFAULT 'card',
                starts_at DATETIME NOT NULL,
                expires_at DATETIME NOT NULL,
                status ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_subs_status (user_id, status),
                CONSTRAINT fk_user_subs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_user_subs_plan FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS league_referees (
                id INT AUTO_INCREMENT PRIMARY KEY,
                league_id INT NOT NULL,
                user_id INT NOT NULL,
                assigned_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_league_referee (league_id, user_id),
                INDEX idx_lr_user (user_id),
                CONSTRAINT fk_lr_league FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
                CONSTRAINT fk_lr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_lr_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $plansCount = (int) $pdo->query('SELECT COUNT(*) FROM subscription_plans')->fetchColumn();
        if ($plansCount === 0) {
            $stmt = $pdo->prepare('
                INSERT INTO subscription_plans
                    (code, name, description, price_pln, duration_days, max_leagues, max_teams_per_league, max_referees_per_league, features_json, is_popular)
                VALUES
                    (:code, :name, :description, :price_pln, :duration_days, :max_leagues, :max_teams_per_league, :max_referees_per_league, :features_json, :is_popular)
            ');

            $defaultPlans = [
                [
                    'code' => 'start',
                    'name' => 'Pakiet Start',
                    'description' => 'Idealny na początek dla lokalnych rozgrywek osiedlowych lub szkolnych.',
                    'price_pln' => 49.00,
                    'duration_days' => 180,
                    'max_leagues' => 1,
                    'max_teams_per_league' => 12,
                    'max_referees_per_league' => 3,
                    'features_json' => json_encode([
                        '1 aktywna liga w systemie',
                        'Do 12 drużyn w lidze',
                        'Do 3 sędziów przypisanych do ligi',
                        'Automatyczny generator terminarza',
                        'Publiczna tabela i statystyki zawodników',
                    ], JSON_UNESCAPED_UNICODE),
                    'is_popular' => 0,
                ],
                [
                    'code' => 'pro',
                    'name' => 'Organizator Pro',
                    'description' => 'Pełne możliwości dla regularnych lig amatorskich i animatorów sportu.',
                    'price_pln' => 119.00,
                    'duration_days' => 365,
                    'max_leagues' => 5,
                    'max_teams_per_league' => 32,
                    'max_referees_per_league' => 15,
                    'features_json' => json_encode([
                        'Do 5 lig jednocześnie',
                        'Do 32 drużyn w każdej lidze',
                        'Do 15 sędziów w lidze',
                        'Pełna obsługa protokołów i sporów',
                        'Priorytetowe wsparcie techniczne',
                    ], JSON_UNESCAPED_UNICODE),
                    'is_popular' => 1,
                ],
                [
                    'code' => 'club',
                    'name' => 'Klub / Związek',
                    'description' => 'Rozwiązanie bez limitów dla dużych związków sportowych i rozgrywek wielosezonowych.',
                    'price_pln' => 249.00,
                    'duration_days' => 365,
                    'max_leagues' => 999,
                    'max_teams_per_league' => 999,
                    'max_referees_per_league' => 999,
                    'features_json' => json_encode([
                        'Nielimitowana liczba lig',
                        'Nielimitowana liczba drużyn',
                        'Nielimitowana liczba sędziów',
                        'Pełna obsługa wielosezonowa',
                        'Dostęp do wszystkich funkcji administracyjnych',
                    ], JSON_UNESCAPED_UNICODE),
                    'is_popular' => 0,
                ],
            ];

            foreach ($defaultPlans as $plan) {
                $stmt->execute($plan);
            }
        }

        $refCount = (int) $pdo->query('SELECT COUNT(*) FROM league_referees')->fetchColumn();
        if ($refCount === 0) {
            $pdo->exec('
                INSERT IGNORE INTO league_referees (league_id, user_id, assigned_by)
                SELECT DISTINCT m.league_id, m.referee_id, l.organizer_id
                FROM matches m
                INNER JOIN leagues l ON m.league_id = l.id
                WHERE m.referee_id IS NOT NULL
            ');
        }

        // Grant an active Pro subscription to any existing organizer who owns leagues and has no active subscription
        $proPlan = $pdo->query("SELECT * FROM subscription_plans WHERE code = 'pro' LIMIT 1")->fetch();
        if ($proPlan) {
            $now = date('Y-m-d H:i:s');
            $expires = date('Y-m-d H:i:s', strtotime('+' . (int) $proPlan['duration_days'] . ' days'));
            $stmtOrgs = $pdo->prepare("
                SELECT DISTINCT u.id
                FROM users u
                LEFT JOIN leagues l ON l.organizer_id = u.id
                WHERE (l.id IS NOT NULL OR u.role = 'organizer')
                  AND NOT EXISTS (
                      SELECT 1 FROM user_subscriptions us
                      WHERE us.user_id = u.id AND us.status = 'active' AND us.expires_at > :now_check
                  )
            ");
            $stmtOrgs->execute(['now_check' => $now]);
            $orgIds = $stmtOrgs->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($orgIds)) {
                $insSub = $pdo->prepare("
                    INSERT INTO user_subscriptions
                        (user_id, plan_id, plan_code, plan_name, price_paid, max_leagues, max_teams_per_league, max_referees_per_league, payment_method, starts_at, expires_at, status)
                    VALUES
                        (:user_id, :plan_id, :plan_code, :plan_name, :price_paid, :max_leagues, :max_teams_per_league, :max_referees_per_league, 'migration', :starts_at, :expires_at, 'active')
                ");
                foreach ($orgIds as $orgId) {
                    $insSub->execute([
                        'user_id' => (int) $orgId,
                        'plan_id' => (int) $proPlan['id'],
                        'plan_code' => $proPlan['code'],
                        'plan_name' => $proPlan['name'],
                        'price_paid' => $proPlan['price_pln'],
                        'max_leagues' => (int) $proPlan['max_leagues'],
                        'max_teams_per_league' => (int) $proPlan['max_teams_per_league'],
                        'max_referees_per_league' => (int) $proPlan['max_referees_per_league'],
                        'starts_at' => $now,
                        'expires_at' => $expires,
                    ]);
                }
            }
        }

        // Normalize legacy non-admin roles to 'user'
        $pdo->exec("UPDATE users SET role = 'user' WHERE role IN ('organizer', 'coach', 'referee')");

        $hasLeagueIcon = (bool) $pdo->query("SHOW COLUMNS FROM leagues LIKE 'icon_path'")->fetch();
        if (!$hasLeagueIcon) {
            $pdo->exec('ALTER TABLE leagues ADD COLUMN icon_path VARCHAR(255) NULL AFTER status');
        }

        // Backfill sample match events for seeded League 3 if it has finished matches 16-21 with zero events
        $l3Events = (int) $pdo->query('SELECT COUNT(*) FROM match_events me INNER JOIN matches m ON me.match_id = m.id WHERE m.league_id = 3')->fetchColumn();
        if ($l3Events === 0) {
            $l3MatchCount = (int) $pdo->query('SELECT COUNT(*) FROM matches WHERE league_id = 3 AND id BETWEEN 16 AND 21')->fetchColumn();
            $l3PlayerCount = (int) $pdo->query('SELECT COUNT(*) FROM players WHERE id IN (115,116,117,118,119,123,124,125,126,132,133,134,135,140,141,142)')->fetchColumn();
            if ($l3MatchCount === 6 && $l3PlayerCount === 16) {
                $pdo->exec("
                    INSERT INTO match_events (match_id, player_id, event_type, minute) VALUES
                    (16, 116, 'goal', 12), (16, 115, 'assist', 12), (16, 117, 'goal', 28), (16, 115, 'assist', 28), (16, 125, 'yellow_card', 34),
                    (17, 133, 'goal', 15), (17, 132, 'assist', 15), (17, 134, 'goal', 39), (17, 141, 'goal', 26), (17, 140, 'assist', 26),
                    (18, 116, 'goal', 14), (18, 115, 'assist', 14), (18, 118, 'goal', 41), (18, 133, 'goal', 29), (18, 132, 'assist', 29),
                    (19, 125, 'goal', 18), (19, 124, 'assist', 18), (19, 123, 'goal', 36), (19, 124, 'assist', 36), (19, 142, 'yellow_card', 40),
                    (20, 116, 'goal', 11), (20, 115, 'assist', 11), (20, 119, 'goal', 32), (20, 117, 'assist', 32),
                    (21, 125, 'goal', 19), (21, 124, 'assist', 19), (21, 126, 'goal', 43), (21, 133, 'goal', 27), (21, 135, 'yellow_card', 45)
                ");
            }
        }

        self::ensureUniqueCoachPerLeague($pdo);
        self::ensureProtocolAuditColumns($pdo);
        self::ensureCoachesAndNotificationsTables($pdo);
        self::ensurePrivateLeagueColumn($pdo);
    }

    private static function ensurePrivateLeagueColumn(PDO $pdo): void
    {
        $hasCol = (bool) $pdo->query("SHOW COLUMNS FROM leagues LIKE 'is_private'")->fetch();
        if (!$hasCol) {
            $pdo->exec('ALTER TABLE leagues ADD COLUMN is_private TINYINT(1) NOT NULL DEFAULT 0 AFTER status');
        }
    }

    private static function ensureCoachesAndNotificationsTables(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS league_coaches (
                id INT AUTO_INCREMENT PRIMARY KEY,
                league_id INT NOT NULL,
                user_id INT NOT NULL,
                assigned_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_league_coach (league_id, user_id),
                INDEX idx_lc_user (user_id),
                CONSTRAINT fk_lc_league FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
                CONSTRAINT fk_lc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_lc_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS league_invitations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                league_id INT NOT NULL,
                invited_user_id INT NOT NULL,
                invited_by INT NOT NULL,
                invite_role ENUM('referee', 'coach') NOT NULL,
                status ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                responded_at DATETIME NULL,
                INDEX idx_li_invited_user (invited_user_id, status),
                INDEX idx_li_league_role (league_id, invite_role, status),
                CONSTRAINT fk_li_league FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
                CONSTRAINT fk_li_invited_user FOREIGN KEY (invited_user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_li_invited_by FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                type VARCHAR(50) NOT NULL,
                title VARCHAR(180) NOT NULL,
                message TEXT NOT NULL,
                invitation_id INT NULL,
                league_id INT NULL,
                is_dismissed TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_notif_user_dismissed (user_id, is_dismissed),
                CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_notif_invitation FOREIGN KEY (invitation_id) REFERENCES league_invitations(id) ON DELETE SET NULL,
                CONSTRAINT fk_notif_league FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $coachCount = (int) $pdo->query('SELECT COUNT(*) FROM league_coaches')->fetchColumn();
        if ($coachCount === 0) {
            $pdo->exec('
                INSERT IGNORE INTO league_coaches (league_id, user_id, assigned_by)
                SELECT DISTINCT t.league_id, t.coach_id, l.organizer_id
                FROM teams t
                INNER JOIN leagues l ON t.league_id = l.id
                WHERE t.coach_id IS NOT NULL
            ');
        }
    }

    private static function ensureProtocolAuditColumns(PDO $pdo): void
    {
        $hasCol = (bool) $pdo->query("SHOW COLUMNS FROM matches LIKE 'protocol_updated_by'")->fetch();
        if ($hasCol) {
            return;
        }

        $pdo->exec('
            ALTER TABLE matches
            ADD COLUMN protocol_updated_by INT NULL AFTER verified_by_away,
            ADD COLUMN protocol_updated_role VARCHAR(30) NULL AFTER protocol_updated_by,
            ADD COLUMN protocol_updated_at DATETIME NULL AFTER protocol_updated_role,
            ADD CONSTRAINT fk_matches_protocol_updated_by FOREIGN KEY (protocol_updated_by) REFERENCES users(id) ON DELETE SET NULL
        ');

        $pdo->exec("
            UPDATE matches
            SET protocol_updated_by = referee_id,
                protocol_updated_role = 'referee'
            WHERE status = 'finished'
              AND referee_id IS NOT NULL
              AND protocol_updated_by IS NULL
        ");
    }

    private static function ensureUniqueCoachPerLeague(PDO $pdo): void
    {
        $hasUniqueLeagueCoach = (bool) $pdo->query("SHOW INDEX FROM teams WHERE Key_name = 'uq_teams_league_coach'")->fetch();
        if ($hasUniqueLeagueCoach) {
            return;
        }

        $duplicates = $pdo->query('
            SELECT league_id, coach_id
            FROM teams
            WHERE coach_id IS NOT NULL
            GROUP BY league_id, coach_id
            HAVING COUNT(*) > 1
        ')->fetchAll();

        if (count($duplicates) > 0) {
            $demoCoaches = [
                ['email' => 'trener4@liga.local', 'first' => 'Andrzej', 'last' => 'Grabowski'],
                ['email' => 'trener5@liga.local', 'first' => 'Kamil', 'last' => 'Kowalczyk'],
                ['email' => 'trener6@liga.local', 'first' => 'Łukasz', 'last' => 'Dąbrowski'],
                ['email' => 'trener7@liga.local', 'first' => 'Mateusz', 'last' => 'Jankowski'],
            ];
            $demoHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

            $checkUserStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $insertUserStmt = $pdo->prepare(
                'INSERT INTO users (email, password_hash, first_name, last_name, full_name, role, is_active)
                 VALUES (:email, :password_hash, :first_name, :last_name, :full_name, \'user\', 1)'
            );

            foreach ($demoCoaches as $dc) {
                $checkUserStmt->execute(['email' => $dc['email']]);
                if (!$checkUserStmt->fetch()) {
                    $insertUserStmt->execute([
                        'email' => $dc['email'],
                        'password_hash' => $demoHash,
                        'first_name' => $dc['first'],
                        'last_name' => $dc['last'],
                        'full_name' => $dc['first'] . ' ' . $dc['last'],
                    ]);
                }
            }

            $teamsByPairStmt = $pdo->prepare(
                'SELECT id FROM teams WHERE league_id = :league_id AND coach_id = :coach_id ORDER BY id ASC'
            );
            $findCandidateStmt = $pdo->prepare(
                'SELECT u.id
                 FROM users u
                 INNER JOIN leagues l ON l.id = :league_id_join
                 WHERE u.is_active = 1
                   AND u.role <> \'admin\'
                   AND NOT EXISTS (
                       SELECT 1 FROM teams t
                       WHERE t.league_id = :league_id_team AND t.coach_id = u.id
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM league_referees lr
                       WHERE lr.league_id = :league_id_ref AND lr.user_id = u.id
                   )
                 ORDER BY
                   CASE WHEN u.email LIKE \'trener%@liga.local\' THEN 0 ELSE 1 END,
                   CASE WHEN u.id = l.organizer_id THEN 1 ELSE 0 END,
                   u.id ASC
                 LIMIT 1'
            );
            $updateCoachStmt = $pdo->prepare('UPDATE teams SET coach_id = :coach_id WHERE id = :id');

            foreach ($duplicates as $dup) {
                $leagueId = (int) $dup['league_id'];
                $coachId = (int) $dup['coach_id'];

                $teamsByPairStmt->execute([
                    'league_id' => $leagueId,
                    'coach_id' => $coachId,
                ]);
                $teamIds = $teamsByPairStmt->fetchAll(PDO::FETCH_COLUMN);

                // Keep the first team with the existing coach; reassign subsequent teams.
                for ($i = 1, $len = count($teamIds); $i < $len; $i++) {
                    $teamId = (int) $teamIds[$i];
                    $findCandidateStmt->execute([
                        'league_id_join' => $leagueId,
                        'league_id_team' => $leagueId,
                        'league_id_ref' => $leagueId,
                    ]);
                    $candidateId = $findCandidateStmt->fetchColumn();

                    $updateCoachStmt->execute([
                        'coach_id' => $candidateId !== false ? (int) $candidateId : null,
                        'id' => $teamId,
                    ]);
                }
            }
        }

        $pdo->exec('ALTER TABLE teams ADD UNIQUE KEY uq_teams_league_coach (league_id, coach_id)');
    }
}
