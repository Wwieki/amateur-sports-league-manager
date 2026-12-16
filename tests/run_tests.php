<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Models/User.php';
require_once __DIR__ . '/../src/Models/League.php';
require_once __DIR__ . '/../src/Models/Team.php';
require_once __DIR__ . '/../src/Models/Player.php';
require_once __DIR__ . '/../src/Models/MatchGame.php';
require_once __DIR__ . '/../src/Models/MatchEvent.php';
require_once __DIR__ . '/../src/Models/SubscriptionPlan.php';
require_once __DIR__ . '/../src/Models/UserSubscription.php';

require_once __DIR__ . '/../src/Repositories/UserRepository.php';
require_once __DIR__ . '/../src/Repositories/LeagueRepository.php';
require_once __DIR__ . '/../src/Repositories/TeamRepository.php';
require_once __DIR__ . '/../src/Repositories/PlayerRepository.php';
require_once __DIR__ . '/../src/Repositories/MatchRepository.php';
require_once __DIR__ . '/../src/Repositories/LeagueRefereeRepository.php';
require_once __DIR__ . '/../src/Repositories/SubscriptionRepository.php';

require_once __DIR__ . '/../src/Services/PasswordService.php';
require_once __DIR__ . '/../src/Services/LeagueIconService.php';
require_once __DIR__ . '/../src/Services/CsrfService.php';
require_once __DIR__ . '/../src/Services/AuthService.php';
require_once __DIR__ . '/../src/Services/StandingsService.php';
require_once __DIR__ . '/../src/Services/ScheduleService.php';

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

function assertEquals(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, "FAIL: {$message} (expected " . var_export($expected, true) . ", got " . var_export($actual, true) . ")\n");
        exit(1);
    }
}

function createInMemoryDb(): PDO
{
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->sqliteCreateFunction('CONCAT', static function (...$args): string {
        return implode('', $args);
    }, -1);

    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('
        CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            first_name TEXT NOT NULL DEFAULT \'\',
            last_name TEXT NOT NULL DEFAULT \'\',
            full_name TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT \'user\',
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE subscription_plans (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            description TEXT NOT NULL,
            price_pln REAL NOT NULL,
            duration_days INTEGER NOT NULL,
            max_leagues INTEGER NOT NULL,
            max_teams_per_league INTEGER NOT NULL,
            max_referees_per_league INTEGER NOT NULL,
            features_json TEXT NOT NULL,
            is_popular INTEGER NOT NULL DEFAULT 0
        );
        CREATE TABLE user_subscriptions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            plan_id INTEGER NOT NULL,
            plan_code TEXT NOT NULL,
            plan_name TEXT NOT NULL,
            price_paid REAL NOT NULL,
            max_leagues INTEGER NOT NULL,
            max_teams_per_league INTEGER NOT NULL,
            max_referees_per_league INTEGER NOT NULL,
            payment_method TEXT NOT NULL DEFAULT \'card\',
            starts_at TEXT NOT NULL,
            expires_at TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT \'active\',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (plan_id) REFERENCES subscription_plans(id) ON DELETE RESTRICT
        );
        CREATE TABLE leagues (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            organizer_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            discipline TEXT NOT NULL,
            season TEXT NOT NULL,
            points_win INTEGER NOT NULL DEFAULT 3,
            points_draw INTEGER NOT NULL DEFAULT 1,
            points_loss INTEGER NOT NULL DEFAULT 0,
            rules TEXT NULL,
            status TEXT NOT NULL DEFAULT \'registration\',
            icon_path TEXT NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE RESTRICT
        );
        CREATE TABLE teams (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            league_id INTEGER NOT NULL,
            coach_id INTEGER NULL,
            name TEXT NOT NULL,
            is_approved INTEGER NOT NULL DEFAULT 0,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
            FOREIGN KEY (coach_id) REFERENCES users(id) ON DELETE SET NULL
        );
        CREATE TABLE players (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            team_id INTEGER NOT NULL,
            first_name TEXT NOT NULL,
            last_name TEXT NOT NULL,
            jersey_number INTEGER NULL,
            position TEXT NULL,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE
        );
        CREATE TABLE matches (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            league_id INTEGER NOT NULL,
            round_number INTEGER NOT NULL,
            home_team_id INTEGER NOT NULL,
            away_team_id INTEGER NOT NULL,
            referee_id INTEGER NULL,
            match_date TEXT NULL,
            venue TEXT NULL,
            home_score INTEGER NULL,
            away_score INTEGER NULL,
            status TEXT NOT NULL DEFAULT \'scheduled\',
            protocol_status TEXT NOT NULL DEFAULT \'none\',
            dispute_note TEXT NULL,
            verified_by_home INTEGER NOT NULL DEFAULT 0,
            verified_by_away INTEGER NOT NULL DEFAULT 0,
            FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
            FOREIGN KEY (home_team_id) REFERENCES teams(id) ON DELETE CASCADE,
            FOREIGN KEY (away_team_id) REFERENCES teams(id) ON DELETE CASCADE,
            FOREIGN KEY (referee_id) REFERENCES users(id) ON DELETE SET NULL
        );
        CREATE TABLE match_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            match_id INTEGER NOT NULL,
            player_id INTEGER NOT NULL,
            event_type TEXT NOT NULL,
            minute INTEGER NULL,
            FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
            FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE
        );
        CREATE TABLE league_referees (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            league_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            assigned_by INTEGER NULL,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (league_id, user_id),
            FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
        );
    ');

    $pdo->exec("
        INSERT INTO subscription_plans (code, name, description, price_pln, duration_days, max_leagues, max_teams_per_league, max_referees_per_league, features_json, is_popular) VALUES
        ('start', 'Pakiet Start', 'Startowy', 49.00, 180, 1, 12, 3, '[\"1 liga\"]', 0),
        ('pro', 'Organizator Pro', 'Pro', 119.00, 365, 5, 32, 15, '[\"5 lig\"]', 1);
    ");

    return $pdo;
}

$_SESSION = [];
$pdo = createInMemoryDb();

$userRepo = new UserRepository($pdo);
$leagueRepo = new LeagueRepository($pdo);
$teamRepo = new TeamRepository($pdo);
$playerRepo = new PlayerRepository($pdo);
$matchRepo = new MatchRepository($pdo);
$leagueRefereeRepo = new LeagueRefereeRepository($pdo);
$subscriptionRepo = new SubscriptionRepository($pdo);

$authService = new AuthService($userRepo);
$standingsService = new StandingsService($matchRepo);
$scheduleService = new ScheduleService($matchRepo, $leagueRepo);

$passed = 0;

// 1. PasswordService: strength validation, hashing, verification, transparent rehash
assertTrue(PasswordService::validateStrength('abc') !== null, 'Short password should fail validation');
assertTrue(PasswordService::validateStrength('abcdefgh') !== null, 'Password without digit should fail validation');
assertTrue(PasswordService::validateStrength('12345678') !== null, 'Password without letter should fail validation');
assertEquals(null, PasswordService::validateStrength('TajneHaslo1'), 'Strong password should pass validation');

$hash = PasswordService::hash('TajneHaslo1');
assertTrue(PasswordService::verify('TajneHaslo1', $hash), 'PasswordService should verify generated hash');
assertTrue(!PasswordService::verify('ZleHaslo1', $hash), 'PasswordService should reject wrong password');

$legacyHash = password_hash('LegacyPass1', PASSWORD_BCRYPT, ['cost' => 4]);
$legacyUserId = $userRepo->create('legacy@test.pl', $legacyHash, 'Jan', 'Legacy', 'user');
$legacyLogin = $authService->login('legacy@test.pl', 'LegacyPass1');
assertTrue($legacyLogin['success'], 'Legacy bcrypt login should succeed');
assertTrue($legacyLogin['user']->passwordHash !== $legacyHash, 'Legacy hash should be transparently rehashed on login');
$passed++;
echo "[PASS] PasswordService (strength, hashing, verify, transparent rehash)\n";

// 2. AuthService: registration with separate first/last name, default 'user' role, auto-login, block, profile & password update
$regWeak = $authService->register('weak@test.pl', 'weak', 'Jan', 'Kowalski', 'weak');
assertTrue(!$regWeak['success'], 'Weak password registration should fail');

$regMismatch = $authService->register('mismatch@test.pl', 'StrongPass1', 'Jan', 'Kowalski', 'OtherPass1');
assertTrue(!$regMismatch['success'], 'Mismatched password confirmation should fail');

$reg = $authService->register('org@test.pl', 'Secret123', 'Jan', 'Organizator', 'Secret123');
assertTrue($reg['success'], 'User registration should succeed');
assertEquals('user', $reg['user']->role, 'New registered user should default to user role');
assertEquals('Jan', $reg['user']->firstName, 'First name should be stored separately');
assertEquals('Organizator', $reg['user']->lastName, 'Last name should be stored separately');
assertEquals($reg['user']->id, (int) ($_SESSION['user_id'] ?? 0), 'Registered user should be logged in automatically');
$orgId = $reg['user']->id;

$regCoach = $authService->register('coach@test.pl', 'Secret123', 'Adam', 'Trener', 'Secret123');
assertTrue($regCoach['success'], 'Second user registration should succeed');
$coachId = $regCoach['user']->id;

$regRef = $authService->register('ref@test.pl', 'Secret123', 'Piotr', 'Sędzia', 'Secret123');
assertTrue($regRef['success'], 'Referee candidate registration should succeed');
$refId = $regRef['user']->id;

$loginOk = $authService->login('coach@test.pl', 'Secret123');
assertTrue($loginOk['success'], 'User login should succeed');

$userRepo->updateRoleAndStatus($coachId, 'user', false);
$loginBlocked = $authService->login('coach@test.pl', 'Secret123');
assertTrue(!$loginBlocked['success'], 'Blocked user login should fail');
$userRepo->updateRoleAndStatus($coachId, 'user', true);

$profUpdate = $authService->updateProfile($coachId, 'Adam', 'NowyTrener', 'coach_new@test.pl');
assertTrue($profUpdate['success'], 'Profile update with separate first/last name should succeed');
assertEquals('Adam NowyTrener', $userRepo->findById($coachId)->getFullName(), 'Updated full name should reflect first and last name');

$pwdUpdate = $authService->changePassword($coachId, 'Secret123', 'NewPass123', 'NewPass123');
assertTrue($pwdUpdate['success'], 'Password change should succeed');
$loginNewPwd = $authService->login('coach_new@test.pl', 'NewPass123');
assertTrue($loginNewPwd['success'], 'Login with new password should succeed');
$passed++;
echo "[PASS] AuthService (separate names, default user role, auto-login, block, profile, password)\n";

// 3. SubscriptionRepository: plans for guests, purchase, upgrade, league limits
$plans = $subscriptionRepo->findAllPlans();
assertEquals(2, count($plans), 'Guest should see available subscription plans');
assertEquals(null, $subscriptionRepo->findActiveByUserId($orgId), 'New user should have no active subscription initially');

$startPlan = $subscriptionRepo->findPlanByCode('start');
assertTrue($startPlan !== null, 'Start plan should exist');
$subscriptionRepo->createSubscription($orgId, $startPlan, 'blik');
$activeSub = $subscriptionRepo->findActiveByUserId($orgId);
assertTrue($activeSub !== null && $activeSub->isCurrentlyActive(), 'Purchased subscription should be active');
assertEquals(1, $activeSub->maxLeagues, 'Start plan should allow 1 league');

$proPlan = $subscriptionRepo->findPlanByCode('pro');
$subscriptionRepo->createSubscription($orgId, $proPlan, 'card');
$upgradedSub = $subscriptionRepo->findActiveByUserId($orgId);
assertEquals(5, $upgradedSub->maxLeagues, 'Upgraded Pro plan should allow 5 leagues');
assertEquals(2, count($subscriptionRepo->findHistoryByUserId($orgId)), 'Subscription history should keep both records');
$passed++;
echo "[PASS] SubscriptionRepository (plans, purchase, upgrade, history)\n";

// 4. League, Teams (approval), Players CRUD, and League Search
$leagueId = $leagueRepo->create($orgId, 'Liga Testowa Nowogród', 'Piłka nożna', 'Jesień 2026', 3, 1, 0, 'Regulamin testowy');
$league2Id = $leagueRepo->create($coachId, 'Liga Siatkówki Złotopole', 'Siatkówka', 'Zima 2026', 3, 0, 0, null);
$league = $leagueRepo->findById($leagueId);
assertTrue($league !== null && $league->rules === 'Regulamin testowy', 'League should be created with rules');

assertEquals(1, count($leagueRepo->search('Nowogród')), 'League search by name should find 1 league');
assertEquals(1, count($leagueRepo->search('Siatkówka')), 'League search by discipline should find 1 league');
assertEquals(2, count($leagueRepo->search('2026')), 'League search by season should find 2 leagues');

$t1 = $teamRepo->create($leagueId, $coachId, 'Team Alpha', true);
$t2 = $teamRepo->create($leagueId, $coachId, 'Team Beta', true);
$t3 = $teamRepo->create($leagueId, $coachId, 'Team Gamma', false);

assertEquals(2, count($teamRepo->findByLeagueId($leagueId, true)), 'Only 2 teams approved initially');
$teamRepo->setApproval($t3, true);
assertEquals(3, count($teamRepo->findByLeagueId($leagueId, true)), '3 teams approved after organizer approval');

$p1 = $playerRepo->create($t1, 'Jan', 'Strzelec', 9, 'Napastnik');
$p2 = $playerRepo->create($t2, 'Piotr', 'Asystent', 10, 'Pomocnik');
$playerRepo->update($p1, 'Jan', 'Snajper', 99, 'Napastnik');
$updatedP1 = $playerRepo->findById($p1);
assertEquals(99, $updatedP1->jerseyNumber, 'Player jersey number should be updated');
$passed++;
echo "[PASS] League, League search, Team approval, and Player CRUD\n";

// 5. LeagueRefereeRepository & referee league visibility isolation
assertTrue($leagueRefereeRepo->assign($leagueId, $refId, $orgId), 'Organizer should assign user as referee to League 1');
assertTrue(!$leagueRefereeRepo->assign($leagueId, $refId, $orgId), 'Duplicate referee assignment should return false');
assertTrue($leagueRefereeRepo->isRefereeForLeague($leagueId, $refId), 'User should be referee in League 1');
assertTrue(!$leagueRefereeRepo->isRefereeForLeague($league2Id, $refId), 'User should NOT be referee in League 2');

$refVisibleLeagues = $leagueRepo->findLeaguesForProtocolUser($refId);
assertEquals(1, count($refVisibleLeagues), 'Referee should only see leagues they are assigned to');
assertEquals($leagueId, $refVisibleLeagues[0]->id, 'Referee should only see League 1');
$passed++;
echo "[PASS] LeagueRefereeRepository & referee league isolation\n";

// 6. ScheduleService: 3 teams odd count + double round-robin + referee removal cleanup
$teams = $teamRepo->findByLeagueId($leagueId, true);
$createdSingle = $scheduleService->generateRoundRobin($league, $teams, '2026-12-10 18:00:00', 'Orlik 1', 7, false, $refId);
assertEquals(3, $createdSingle, '3 teams single round-robin should create 3 matches');

$leagueRefereeRepo->remove($leagueId, $refId);
assertTrue(!$leagueRefereeRepo->isRefereeForLeague($leagueId, $refId), 'Referee should be removed from League 1');
assertEquals(0, count($leagueRepo->findLeaguesForProtocolUser($refId)), 'Removed referee should no longer see League 1');
$matchesAfterRefRemove = $matchRepo->findByLeagueId($leagueId);
assertEquals(null, $matchesAfterRefRemove[0]->refereeId, 'Scheduled match referee should be cleared after removal');

$createdDouble = $scheduleService->generateRoundRobin($league, $teams, '2026-12-10 18:00:00', 'Orlik 1', 7, true);
assertEquals(6, $createdDouble, '3 teams double round-robin should create 6 matches');
$passed++;
echo "[PASS] ScheduleService (single & double round-robin, referee cleanup)\n";

// 7. Match Protocol, Events, Verification, Dispute & Standings head-to-head
$matches = $matchRepo->findByLeagueId($leagueId);
$m1 = $matches[0];
$matchRepo->updateScore($m1->id, 2, 1, $orgId);
$m1After = $matchRepo->findById($m1->id);
assertEquals('submitted', $m1After->protocolStatus, 'Protocol status should be submitted after score');

$matchRepo->verifyProtocolByCoach($m1->id, 'home');
$m1Verified = $matchRepo->findById($m1->id);
assertEquals('verified', $m1Verified->protocolStatus, 'Protocol status should be verified after coach confirmation');

$matchRepo->disputeProtocol($m1->id, 'Błędny wynik');
assertEquals('disputed', $matchRepo->findById($m1->id)->protocolStatus, 'Protocol status should be disputed');
$matchRepo->resolveDispute($m1->id);
assertEquals('verified', $matchRepo->findById($m1->id)->protocolStatus, 'Protocol status should be verified after dispute resolution');

$matchRepo->addEvent($m1->id, $p1, 'goal', 15);
$matchRepo->addEvent($m1->id, $p2, 'assist', 15);
$stats = $standingsService->getPlayerStats($leagueId, 'goals', 10);
assertEquals(2, count($stats), 'Player stats should return 2 players');
assertEquals(1, (int) $stats[0]['goals'], 'Top scorer should have 1 goal');
$passed++;
echo "[PASS] Match protocol, verification, dispute, and player stats\n";

// 8. StandingsService head-to-head tie-breaker test
$h2hTeams = [
    new Team(['id' => 10, 'name' => 'Alpha FC', 'is_approved' => 1]),
    new Team(['id' => 11, 'name' => 'Beta FC', 'is_approved' => 1]),
    new Team(['id' => 12, 'name' => 'Gamma FC', 'is_approved' => 1]),
];
$h2hMatches = [
    new MatchGame(['id' => 1, 'home_team_id' => 10, 'away_team_id' => 11, 'home_score' => 2, 'away_score' => 1, 'status' => 'finished']),
    new MatchGame(['id' => 2, 'home_team_id' => 10, 'away_team_id' => 12, 'home_score' => 0, 'away_score' => 4, 'status' => 'finished']),
    new MatchGame(['id' => 3, 'home_team_id' => 11, 'away_team_id' => 12, 'home_score' => 3, 'away_score' => 0, 'status' => 'finished']),
    new MatchGame(['id' => 4, 'home_team_id' => 12, 'away_team_id' => 10, 'home_score' => 2, 'away_score' => 0, 'status' => 'finished']),
];
$table = $standingsService->calculateStandings($league, $h2hTeams, $h2hMatches);
assertEquals('Gamma FC', $table[0]['team_name'], 'Gamma FC should be 1st with 6 pts');
assertEquals('Alpha FC', $table[1]['team_name'], 'Alpha FC should be 2nd via head-to-head despite worse overall GD');
assertEquals('Beta FC', $table[2]['team_name'], 'Beta FC should be 3rd');
$passed++;
echo "[PASS] StandingsService head-to-head tie-breaker\n";

// 9. CsrfService verification
$token = CsrfService::getToken();
assertTrue(CsrfService::verify($token), 'Valid CSRF token should verify');
assertTrue(!CsrfService::verify('invalid-token'), 'Invalid CSRF token should fail');
$passed++;
echo "[PASS] CsrfService token generation and verification\n";

// 10. LeagueIconService PNG validation & icon_path persistence
$tmpDir = sys_get_temp_dir();
$validPngPath = $tmpDir . DIRECTORY_SEPARATOR . 'test_league_icon_' . uniqid('', true) . '.png';
$invalidTxtPath = $tmpDir . DIRECTORY_SEPARATOR . 'test_league_icon_' . uniqid('', true) . '.txt';
$tinyPngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
file_put_contents($validPngPath, base64_decode($tinyPngBase64));
file_put_contents($invalidTxtPath, 'not a png file');

assertEquals(null, LeagueIconService::validatePngFile($validPngPath), 'Valid 1x1 PNG should pass validation');
assertTrue(LeagueIconService::validatePngFile($invalidTxtPath) !== null, 'Non-PNG file should fail validation');

@unlink($validPngPath);
@unlink($invalidTxtPath);

$iconLeagueId = $leagueRepo->create($orgId, 'Liga z Ikoną', 'Piłka nożna', 'Wiosna 2027', 3, 1, 0, null, 'public/uploads/leagues/test.png');
$iconLeague = $leagueRepo->findById($iconLeagueId);
assertEquals('public/uploads/leagues/test.png', $iconLeague->iconPath, 'League icon_path should be persisted on create');
$leagueRepo->update($iconLeagueId, 'Liga z Ikoną', 'Piłka nożna', 'Wiosna 2027', 3, 1, 0, null, 'active', 'public/uploads/leagues/updated.png');
assertEquals('public/uploads/leagues/updated.png', $leagueRepo->findById($iconLeagueId)->iconPath, 'League icon_path should be persisted on update');
$passed++;
echo "[PASS] LeagueIconService PNG validation & icon_path persistence\n";

echo "\nAll {$passed} test suites passed.\n";
