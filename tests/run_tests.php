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
require_once __DIR__ . '/../src/Repositories/LeagueCoachRepository.php';
require_once __DIR__ . '/../src/Repositories/NotificationRepository.php';
require_once __DIR__ . '/../src/Repositories/SubscriptionRepository.php';

require_once __DIR__ . '/../src/Services/PasswordService.php';
require_once __DIR__ . '/../src/Services/LeagueIconService.php';
require_once __DIR__ . '/../src/Services/CsrfService.php';
require_once __DIR__ . '/../src/Services/AuthService.php';
require_once __DIR__ . '/../src/Services/StandingsService.php';
require_once __DIR__ . '/../src/Services/ScheduleService.php';
require_once __DIR__ . '/../src/Controllers/MatchController.php';
require_once __DIR__ . '/../src/Controllers/TeamController.php';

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
            is_private INTEGER NOT NULL DEFAULT 0,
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
            UNIQUE (league_id, coach_id),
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
            protocol_updated_by INTEGER NULL,
            protocol_updated_role TEXT NULL,
            protocol_updated_at TEXT NULL,
            FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
            FOREIGN KEY (home_team_id) REFERENCES teams(id) ON DELETE CASCADE,
            FOREIGN KEY (away_team_id) REFERENCES teams(id) ON DELETE CASCADE,
            FOREIGN KEY (referee_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (protocol_updated_by) REFERENCES users(id) ON DELETE SET NULL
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
        CREATE TABLE league_coaches (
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
        CREATE TABLE league_invitations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            league_id INTEGER NOT NULL,
            invited_user_id INTEGER NOT NULL,
            invited_by INTEGER NOT NULL,
            invite_role TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT \'pending\',
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            responded_at TEXT NULL,
            FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE,
            FOREIGN KEY (invited_user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE CASCADE
        );
        CREATE TABLE notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            type TEXT NOT NULL,
            title TEXT NOT NULL,
            message TEXT NOT NULL,
            invitation_id INTEGER NULL,
            league_id INTEGER NULL,
            is_dismissed INTEGER NOT NULL DEFAULT 0,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (invitation_id) REFERENCES league_invitations(id) ON DELETE SET NULL,
            FOREIGN KEY (league_id) REFERENCES leagues(id) ON DELETE CASCADE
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
$leagueCoachRepo = new LeagueCoachRepository($pdo);
$notificationRepo = new NotificationRepository($pdo);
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

$regCoach2 = $authService->register('coach2@test.pl', 'Secret123', 'Marek', 'Trener2', 'Secret123');
assertTrue($regCoach2['success'], 'Coach 2 registration should succeed');
$coach2Id = $regCoach2['user']->id;

$regCoach3 = $authService->register('coach3@test.pl', 'Secret123', 'Andrzej', 'Trener3', 'Secret123');
assertTrue($regCoach3['success'], 'Coach 3 registration should succeed');
$coach3Id = $regCoach3['user']->id;

$t1 = $teamRepo->create($leagueId, $coachId, 'Team Alpha', true);
$t2 = $teamRepo->create($leagueId, $coach2Id, 'Team Beta', true);
$t3 = $teamRepo->create($leagueId, $coach3Id, 'Team Gamma', false);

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
$m1AfterHome = $matchRepo->findById($m1->id);
assertTrue($m1AfterHome->verifiedByHome && !$m1AfterHome->verifiedByAway, 'Home coach should be marked verified while away remains pending');
assertEquals('submitted', $m1AfterHome->protocolStatus, 'Protocol status should remain submitted until both coaches confirm');

$matchRepo->verifyProtocolByCoach($m1->id, 'away');
$m1Verified = $matchRepo->findById($m1->id);
assertTrue($m1Verified->verifiedByHome && $m1Verified->verifiedByAway, 'Both coaches should be marked verified');
assertEquals('verified', $m1Verified->protocolStatus, 'Protocol status should be verified after both coaches confirm');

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
    new MatchGame(['id' => 1, 'home_team_id' => 10, 'away_team_id' => 11, 'home_score' => 2, 'away_score' => 1, 'status' => 'finished', 'protocol_status' => 'verified']),
    new MatchGame(['id' => 2, 'home_team_id' => 10, 'away_team_id' => 12, 'home_score' => 0, 'away_score' => 4, 'status' => 'finished', 'protocol_status' => 'verified']),
    new MatchGame(['id' => 3, 'home_team_id' => 11, 'away_team_id' => 12, 'home_score' => 3, 'away_score' => 0, 'status' => 'finished', 'protocol_status' => 'verified']),
    new MatchGame(['id' => 4, 'home_team_id' => 12, 'away_team_id' => 10, 'home_score' => 2, 'away_score' => 0, 'status' => 'finished', 'protocol_status' => 'verified']),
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

// 11. Unique coach per league enforcement
$existingCoachTeam = $teamRepo->findByLeagueIdAndCoachId($leagueId, $coachId);
assertTrue($existingCoachTeam !== null && $existingCoachTeam->id === $t1, 'findByLeagueIdAndCoachId should return existing team');
assertEquals(null, $teamRepo->findByLeagueIdAndCoachId($leagueId, $coachId, $t1), 'findByLeagueIdAndCoachId with excludeTeamId should return null');

$duplicateBlocked = false;
try {
    $teamRepo->create($leagueId, $coachId, 'Team Duplicate Coach', true);
} catch (PDOException $e) {
    $duplicateBlocked = true;
}
assertTrue($duplicateBlocked, 'Same coach cannot train two teams in the same league');

$otherLeagueTeamId = $teamRepo->create($league2Id, $coachId, 'Team In League 2', true);
assertTrue($otherLeagueTeamId > 0, 'Same coach CAN train a team in a different league');

$nullCoachTeam1 = $teamRepo->create($league2Id, null, 'Team Unassigned 1', false);
$nullCoachTeam2 = $teamRepo->create($league2Id, null, 'Team Unassigned 2', false);
assertTrue($nullCoachTeam1 > 0 && $nullCoachTeam2 > 0, 'Multiple unassigned (NULL coach) teams should be allowed in the same league');

$updateDuplicateBlocked = false;
try {
    $teamRepo->updateCoach($nullCoachTeam1, $coachId);
} catch (PDOException $e) {
    $updateDuplicateBlocked = true;
}
assertTrue($updateDuplicateBlocked, 'Updating team coach to an already assigned coach in the same league should fail');

$teamRepo->updateCoach($nullCoachTeam1, $coach2Id);
assertEquals($coach2Id, $teamRepo->findById($nullCoachTeam1)->coachId, 'Updating team coach to a free coach should succeed');
$passed++;
echo "[PASS] Unique coach per league enforcement\n";

// 12. Protocol goal counting, score sync, and score-vs-goals validation
$matchController = new MatchController($leagueRepo, $matchRepo, $playerRepo, $leagueRefereeRepo, $authService);
$mProtoId = $matchRepo->create($leagueId, 99, $t1, $t2, '2026-12-22 18:00:00', 'Orlik 1', $refId);
$mProto = $matchRepo->findById($mProtoId);

assertEquals(['home' => 0, 'away' => 0], $matchRepo->getGoalCountsByMatchId($mProtoId, $t1, $t2), 'Initial goal counts should be 0:0');
assertEquals(null, $matchController->validateScoreAgainstGoals($mProto, 0, 0), '0:0 score should be valid when 0 goals recorded');
assertTrue($matchController->validateScoreAgainstGoals($mProto, 1, 0) !== null, '1:0 score should be rejected when 0 goals recorded');
assertTrue($matchController->validateScoreAgainstGoals($mProto, -1, 0) !== null, 'Negative score should be rejected');

$g1Id = $matchRepo->addEvent($mProtoId, $p1, 'goal', 10);
$countsAfterG1 = $matchRepo->getGoalCountsByMatchId($mProtoId, $t1, $t2);
assertEquals(['home' => 1, 'away' => 0], $countsAfterG1, 'Goal count should reflect 1 home goal');
$matchRepo->syncScoreFromEvents($mProtoId, $countsAfterG1['home'], $countsAfterG1['away']);
$mProtoAfterG1 = $matchRepo->findById($mProtoId);
assertEquals(1, $mProtoAfterG1->homeScore, 'Draft home_score should sync to 1');
assertEquals(0, $mProtoAfterG1->awayScore, 'Draft away_score should sync to 0');
assertEquals('scheduled', $mProtoAfterG1->status, 'Match should stay scheduled until score is explicitly confirmed');

$matchRepo->addEvent($mProtoId, $p2, 'assist', 12);
$countsAfterAssist = $matchRepo->getGoalCountsByMatchId($mProtoId, $t1, $t2);
assertEquals(['home' => 1, 'away' => 0], $countsAfterAssist, 'Assist event must not change goal counts');

assertTrue($matchController->validateScoreAgainstGoals($mProtoAfterG1, 2, 0) !== null, '2:0 score should be rejected when only 1 home goal recorded');
assertEquals(null, $matchController->validateScoreAgainstGoals($mProtoAfterG1, 1, 0), '1:0 score should pass validation when 1 home goal recorded');

$g2Id = $matchRepo->addEvent($mProtoId, $p2, 'goal', 25);
$countsAfterG2 = $matchRepo->getGoalCountsByMatchId($mProtoId, $t1, $t2);
assertEquals(['home' => 1, 'away' => 1], $countsAfterG2, 'Goal count should reflect 1:1');
$matchRepo->syncScoreFromEvents($mProtoId, $countsAfterG2['home'], $countsAfterG2['away']);
assertEquals(1, $matchRepo->findById($mProtoId)->awayScore, 'away_score should sync to 1');

$matchRepo->deleteEvent($g1Id);
$countsAfterDelete = $matchRepo->getGoalCountsByMatchId($mProtoId, $t1, $t2);
assertEquals(['home' => 0, 'away' => 1], $countsAfterDelete, 'Goal count should update to 0:1 after deleting home goal');
$matchRepo->syncScoreFromEvents($mProtoId, $countsAfterDelete['home'], $countsAfterDelete['away']);
assertEquals(0, $matchRepo->findById($mProtoId)->homeScore, 'home_score should sync back to 0 after deleting goal');
assertTrue($matchController->validateScoreAgainstGoals($matchRepo->findById($mProtoId), 1, 1) !== null, '1:1 should be rejected after deleting home goal');
assertEquals(null, $matchController->validateScoreAgainstGoals($matchRepo->findById($mProtoId), 0, 1), '0:1 should pass validation after deleting home goal');
$passed++;
echo "[PASS] Protocol goal counts, score sync, and score-vs-goals validation\n";

// 13. Protocol sections & two-coach approval transitions (referee -> coaches -> second coach)
$leagueRefereeRepo->assign($leagueId, $refId, $orgId);
$_SESSION['user_id'] = $refId;
$refDataBefore = $matchController->getProtocolPageData($leagueId, $mProtoId);
$pendingFillIds = array_map(static fn(MatchGame $m): int => $m->id, $refDataBefore['refereeSections']['pending_fill'] ?? []);
assertTrue(in_array($mProtoId, $pendingFillIds, true), 'Scheduled match should appear in referee pending_fill section');

$_SESSION['user_id'] = $coachId;
$c1DataBefore = $matchController->getProtocolPageData($leagueId, $mProtoId);
$c1FillingIds = array_map(static fn(MatchGame $m): int => $m->id, $c1DataBefore['coachSections']['referee_filling'] ?? []);
assertTrue(in_array($mProtoId, $c1FillingIds, true), 'Scheduled match should appear in coach referee_filling section');

// Referee submits 0:1 score
$matchRepo->updateScore($mProtoId, 0, 1, $refId);

$_SESSION['user_id'] = $refId;
$refDataAfterSubmit = $matchController->getProtocolPageData($leagueId, $mProtoId);
$waitingCoachesIds = array_map(static fn(MatchGame $m): int => $m->id, $refDataAfterSubmit['refereeSections']['waiting_coaches'] ?? []);
assertTrue(in_array($mProtoId, $waitingCoachesIds, true), 'Submitted match should move to referee waiting_coaches section');

$_SESSION['user_id'] = $coachId;
$c1DataAfterSubmit = $matchController->getProtocolPageData($leagueId, $mProtoId);
$c1ApproveIds = array_map(static fn(MatchGame $m): int => $m->id, $c1DataAfterSubmit['coachSections']['to_approve'] ?? []);
assertTrue(in_array($mProtoId, $c1ApproveIds, true), 'Submitted match should appear in coach 1 to_approve section');

// Coach 1 (home) confirms -> moves to waiting_other_coach for Coach 1, stays in to_approve for Coach 2
$matchRepo->verifyProtocolByCoach($mProtoId, 'home');

$_SESSION['user_id'] = $coachId;
$c1DataAfterOwn = $matchController->getProtocolPageData($leagueId, $mProtoId);
$c1WaitingIds = array_map(static fn(MatchGame $m): int => $m->id, $c1DataAfterOwn['coachSections']['waiting_other_coach'] ?? []);
assertTrue(in_array($mProtoId, $c1WaitingIds, true), 'Match confirmed by coach 1 should move to waiting_other_coach section');
assertTrue($c1DataAfterOwn['coachMatchState']['hasCurrentCoachVerified'] && !$c1DataAfterOwn['coachMatchState']['hasOtherCoachVerified'], 'Coach 1 state should show waiting for other coach');

$_SESSION['user_id'] = $coach2Id;
$c2DataBeforeOwn = $matchController->getProtocolPageData($leagueId, $mProtoId);
$c2ApproveIds = array_map(static fn(MatchGame $m): int => $m->id, $c2DataBeforeOwn['coachSections']['to_approve'] ?? []);
assertTrue(in_array($mProtoId, $c2ApproveIds, true), 'Match should remain in coach 2 to_approve section');
assertTrue(!$c2DataBeforeOwn['coachMatchState']['hasCurrentCoachVerified'] && $c2DataBeforeOwn['coachMatchState']['hasOtherCoachVerified'], 'Coach 2 state should show first coach already verified');

// Coach 2 (away) confirms -> moves to verified for both coaches and referee
$matchRepo->verifyProtocolByCoach($mProtoId, 'away');

$_SESSION['user_id'] = $coachId;
$c1DataFinal = $matchController->getProtocolPageData($leagueId, $mProtoId);
$c1VerifiedIds = array_map(static fn(MatchGame $m): int => $m->id, $c1DataFinal['coachSections']['verified'] ?? []);
assertTrue(in_array($mProtoId, $c1VerifiedIds, true), 'Fully verified match should move to coach verified section');

$_SESSION['user_id'] = $refId;
$refDataFinal = $matchController->getProtocolPageData($leagueId, $mProtoId);
$refVerifiedIds = array_map(static fn(MatchGame $m): int => $m->id, $refDataFinal['refereeSections']['verified'] ?? []);
assertTrue(in_array($mProtoId, $refVerifiedIds, true), 'Fully verified match should move to referee verified section');
$passed++;
echo "[PASS] Protocol sections & two-coach approval transitions\n";

// 14. Protocol event editing & role permissions (referee & organizer allowed, coach denied)
$_SESSION['user_id'] = $refId;
$refEditData = $matchController->getProtocolPageData($leagueId, $mProtoId, $g2Id);
assertTrue($refEditData['editEvent'] !== null && $refEditData['editEvent']->id === $g2Id, 'Assigned referee should be able to open event for editing');

$_SESSION['user_id'] = $orgId;
$orgEditData = $matchController->getProtocolPageData($leagueId, $mProtoId, $g2Id);
assertTrue($orgEditData['editEvent'] !== null && $orgEditData['editEvent']->id === $g2Id, 'League organizer should be able to open event for editing');

$_SESSION['user_id'] = $coachId;
$coachEditData = $matchController->getProtocolPageData($leagueId, $mProtoId, $g2Id);
assertEquals(null, $coachEditData['editEvent'], 'Coach must not receive editEvent');

// Change g2 from away goal (p2, 25') to home goal (p1, 40') -> score syncs from 0:1 to 1:0
$matchRepo->updateEvent($g2Id, $p1, 'goal', 40);
$editedEvent = $matchRepo->findEventById($g2Id);
assertEquals($p1, $editedEvent->playerId, 'Edited event player_id should update');
assertEquals('goal', $editedEvent->eventType, 'Edited event type should remain goal');
assertEquals(40, $editedEvent->minute, 'Edited event minute should update');
$countsAfterEdit = $matchRepo->getGoalCountsByMatchId($mProtoId, $t1, $t2);
assertEquals(['home' => 1, 'away' => 0], $countsAfterEdit, 'Goal counts should reflect team change after editing goal event');
$matchRepo->syncScoreFromEvents($mProtoId, $countsAfterEdit['home'], $countsAfterEdit['away']);
$mAfterGoalEdit = $matchRepo->findById($mProtoId);
assertEquals(1, $mAfterGoalEdit->homeScore, 'Home score should sync to 1 after moving goal to home player');
assertEquals(0, $mAfterGoalEdit->awayScore, 'Away score should sync to 0 after moving goal to home player');
$passed++;
echo "[PASS] Protocol event editing & permission checks\n";

// 15. Referees and organizers cannot register their own teams
$teamController = new TeamController(
    $leagueRepo,
    $teamRepo,
    $playerRepo,
    $userRepo,
    $leagueRefereeRepo,
    $leagueCoachRepo,
    $subscriptionRepo,
    $authService
);

$refUser = $userRepo->findById($refId);
assertTrue($teamController->getTeamRegistrationRestriction($refUser) !== null, 'Assigned referee must be blocked from registering a team');

$orgUser = $userRepo->findById($orgId);
assertTrue($teamController->getTeamRegistrationRestriction($orgUser) !== null, 'League organizer must be blocked from registering a team');

$regSubOnly = $authService->register('subonly@test.pl', 'Secret123', 'Karol', 'Subskrybent', 'Secret123');
assertTrue($regSubOnly['success'], 'Subscriber user registration should succeed');
$subOnlyId = $regSubOnly['user']->id;
$subscriptionRepo->createSubscription($subOnlyId, $startPlan, 'card');
assertTrue($teamController->getTeamRegistrationRestriction($userRepo->findById($subOnlyId)) !== null, 'User with active organizer subscription must be blocked from registering a team');

assertEquals(null, $teamController->getTeamRegistrationRestriction($userRepo->findById($coach3Id)), 'Regular user/coach should be allowed to register a team');

$_SESSION['user_id'] = $refId;
$refTeamsData = $teamController->getTeamsPageData($leagueId);
assertTrue($refTeamsData['teamRegistrationRestriction'] !== null, 'getTeamsPageData should pass restriction for referee');

$leagueRefereeRepo->remove($leagueId, $refId);
assertEquals(null, $teamController->getTeamRegistrationRestriction($userRepo->findById($refId)), 'User removed as referee from all leagues can register a team again');

$passed++;
echo "[PASS] Referees & organizers blocked from registering teams\n";

// 16. Protocol last editor tracking & verification reset on verified protocol edit
$matchRepo->recordProtocolEdit($mProtoId, $refId, 'referee', false);
$mWithEditor = $matchRepo->findById($mProtoId);
assertEquals($refId, $mWithEditor->protocolUpdatedBy, 'protocol_updated_by should record referee ID');
assertEquals('referee', $mWithEditor->protocolUpdatedRole, 'protocol_updated_role should be referee');
assertEquals('Sędzia', $mWithEditor->getProtocolUpdatedRoleLabel(), 'Role label should be Sędzia');
assertTrue($mWithEditor->protocolUpdatedByName !== null && $mWithEditor->protocolUpdatedByName !== '', 'protocolUpdatedByName should be populated via JOIN');

$matchRepo->verifyProtocolByCoach($mProtoId, 'home');
$matchRepo->verifyProtocolByCoach($mProtoId, 'away');
assertEquals('verified', $matchRepo->findById($mProtoId)->protocolStatus, 'Protocol should be verified by both coaches');

// Editing a verified protocol as organizer should reset verification and record organizer as last editor
$matchRepo->recordProtocolEdit($mProtoId, $orgId, 'organizer', true);
$mAfterOrgEdit = $matchRepo->findById($mProtoId);
assertEquals('submitted', $mAfterOrgEdit->protocolStatus, 'Editing a verified protocol should reset status to submitted');
assertTrue(!$mAfterOrgEdit->verifiedByHome && !$mAfterOrgEdit->verifiedByAway, 'Editing a verified protocol should reset both coach confirmations');
assertEquals($orgId, $mAfterOrgEdit->protocolUpdatedBy, 'protocol_updated_by should update to organizer ID');
assertEquals('Organizator', $mAfterOrgEdit->getProtocolUpdatedRoleLabel(), 'Role label should be Organizator');

$passed++;
echo "[PASS] Protocol last editor tracking & verification reset\n";

// 17. StandingsService only counts matches verified by BOTH coaches
$unverifiedMatches = [
    new MatchGame(['id' => 101, 'home_team_id' => 10, 'away_team_id' => 11, 'home_score' => 3, 'away_score' => 0, 'status' => 'finished', 'protocol_status' => 'submitted', 'verified_by_home' => 1, 'verified_by_away' => 0]),
    new MatchGame(['id' => 102, 'home_team_id' => 11, 'away_team_id' => 12, 'home_score' => 2, 'away_score' => 2, 'status' => 'finished', 'protocol_status' => 'disputed', 'verified_by_home' => 1, 'verified_by_away' => 0]),
    new MatchGame(['id' => 103, 'home_team_id' => 10, 'away_team_id' => 12, 'home_score' => 1, 'away_score' => 0, 'status' => 'finished', 'protocol_status' => 'verified', 'verified_by_home' => 1, 'verified_by_away' => 1]),
];
$partialTable = $standingsService->calculateStandings($league, $h2hTeams, $unverifiedMatches);
$pointsByName = [];
$playedByName = [];
foreach ($partialTable as $row) {
    $pointsByName[$row['team_name']] = $row['points'];
    $playedByName[$row['team_name']] = $row['played'];
}
assertEquals(1, $playedByName['Alpha FC'], 'Only the fully verified match should count as played for Alpha FC');
assertEquals(3, $pointsByName['Alpha FC'], 'Alpha FC should have 3 points from the verified match only');
assertEquals(0, $playedByName['Beta FC'], 'Beta FC should have 0 played matches when none are verified');
assertEquals(0, $pointsByName['Beta FC'], 'Beta FC should have 0 points until both coaches verify');
$passed++;
echo "[PASS] StandingsService counts only matches verified by both coaches\n";

// 18. Partial verification edit reset (1 coach verified -> editor modifies protocol -> verification resets)
$matchRepo->updateScore($mProtoId, 1, 0, $refId);
$matchRepo->verifyProtocolByCoach($mProtoId, 'home');
$mPartialBeforeEdit = $matchRepo->findById($mProtoId);
assertTrue($mPartialBeforeEdit->verifiedByHome && !$mPartialBeforeEdit->verifiedByAway, 'Only home coach should be verified');
$matchRepo->recordProtocolEdit($mProtoId, $refId, 'referee', true);
$mPartialAfterEdit = $matchRepo->findById($mProtoId);
assertTrue(!$mPartialAfterEdit->verifiedByHome && !$mPartialAfterEdit->verifiedByAway, 'Editing a partially verified protocol must reset the first coach confirmation');
assertEquals('submitted', $mPartialAfterEdit->protocolStatus, 'Protocol status should remain submitted after partial verification reset');
$passed++;
echo "[PASS] Partial verification edit reset\n";

// 19. LeagueCoachRepository & NotificationRepository invitations/dismissal flow
assertTrue($leagueCoachRepo->assign($leagueId, $coachId, $orgId), 'Assigning coach to league should succeed');
assertTrue(!$leagueCoachRepo->assign($leagueId, $coachId, $orgId), 'Duplicate coach assignment should return false');
assertTrue($leagueCoachRepo->isCoachForLeague($leagueId, $coachId), 'Coach should be registered in league_coaches');

$regInvitedCoach = $authService->register('invited_coach@test.pl', 'Secret123', 'Karol', 'NowyTrener', 'Secret123');
assertTrue($regInvitedCoach['success'], 'Invited coach registration should succeed');
$invitedCoachId = $regInvitedCoach['user']->id;

$invCoachId = $notificationRepo->createInvitation($leagueId, $invitedCoachId, $orgId, 'coach');
assertTrue($invCoachId > 0, 'Coach invitation should be created');
assertTrue($notificationRepo->hasPendingInvitation($leagueId, $invitedCoachId, 'coach'), 'Pending coach invitation should be detected');

$notifInviteId = $notificationRepo->createNotification(
    $invitedCoachId,
    'league_invitation',
    'Prośba o dołączenie jako trener',
    'Zaproszenie do ligi',
    $invCoachId,
    $leagueId
);
assertEquals(1, $notificationRepo->countActiveByUserId($invitedCoachId), 'Invited user should have 1 active notification');

// Accepting invitation assigns coach & creates organizer notification, while keeping user notification until dismissed
$leagueCoachRepo->assign($leagueId, $invitedCoachId, $orgId);
$notificationRepo->updateInvitationStatus($invCoachId, 'accepted');
$orgNotifId = $notificationRepo->createNotification(
    $orgId,
    'invitation_accepted',
    'Zaproszenie trenera zaakceptowane',
    'Trener zaakceptował zaproszenie',
    $invCoachId,
    $leagueId
);
assertTrue($leagueCoachRepo->isCoachForLeague($leagueId, $invitedCoachId), 'Accepted coach should now be in league_coaches');
assertEquals(1, $notificationRepo->countActiveByUserId($invitedCoachId), 'User notification should stay active until checkmark dismissal');
assertEquals(1, $notificationRepo->countActiveByUserId($orgId), 'Organizer should receive acceptance notification');

assertTrue($notificationRepo->dismissNotification($notifInviteId, $invitedCoachId), 'Dismissing user notification should succeed');
assertEquals(0, $notificationRepo->countActiveByUserId($invitedCoachId), 'User notification should disappear only after checkmark dismissal');
assertTrue($notificationRepo->dismissNotification($orgNotifId, $orgId), 'Dismissing organizer notification should succeed');
assertEquals(0, $notificationRepo->countActiveByUserId($orgId), 'Organizer notification should disappear after dismissal');

// Removing coach from league clears teams.coach_id in that league
$tempTeamId = $teamRepo->create($leagueId, $invitedCoachId, 'Team Coach Removal Test', true);
$leagueCoachRepo->remove($leagueId, $invitedCoachId);
assertTrue(!$leagueCoachRepo->isCoachForLeague($leagueId, $invitedCoachId), 'Removed coach should no longer be in league_coaches');
assertEquals(null, $teamRepo->findById($tempTeamId)->coachId, 'Removing coach from league should clear teams.coach_id');

$passed++;
echo "[PASS] LeagueCoachRepository & NotificationRepository invitations/dismissal flow\n";

// 20. Private leagues visibility & access isolation
$privateLeagueId = $leagueRepo->create(
    $orgId,
    'Prywatna Liga Zamknięta',
    'Piłka nożna',
    'Wiosna 2027',
    3,
    1,
    0,
    null,
    null,
    true
);
$privateLeague = $leagueRepo->findById($privateLeagueId);
assertTrue($privateLeague !== null && $privateLeague->isPrivate === true, 'Created league should be marked private');

$regOutsider = $authService->register('outsider@test.pl', 'Secret123', 'Jan', 'Zewnętrzny', 'Secret123');
assertTrue($regOutsider['success'], 'Outsider user registration should succeed');
$outsiderUser = $regOutsider['user'];

$adminId = $userRepo->create('admin_priv@test.pl', PasswordService::hash('Secret123'), 'Admin', 'Test', 'admin');
$adminUser = $userRepo->findById($adminId);

$guestVisibleIds = array_map(static fn(League $l): int => $l->id, $leagueRepo->findVisibleForUser(null));
assertTrue(!in_array($privateLeagueId, $guestVisibleIds, true), 'Guest must not see private league in findVisibleForUser');
assertTrue(!$leagueRepo->canUserViewLeague($privateLeague, null), 'Guest must fail canUserViewLeague on private league');
assertEquals(0, count($leagueRepo->searchVisibleForUser('Zamknięta', null)), 'Guest must not find private league via search');

$outsiderVisibleIds = array_map(static fn(League $l): int => $l->id, $leagueRepo->findVisibleForUser($outsiderUser));
assertTrue(!in_array($privateLeagueId, $outsiderVisibleIds, true), 'Unrelated user must not see private league');
assertTrue(!$leagueRepo->canUserViewLeague($privateLeague, $outsiderUser), 'Unrelated user must fail canUserViewLeague');

$orgVisibleIds = array_map(static fn(League $l): int => $l->id, $leagueRepo->findVisibleForUser($orgUser));
assertTrue(in_array($privateLeagueId, $orgVisibleIds, true), 'Organizer must see their own private league');
assertTrue($leagueRepo->canUserViewLeague($privateLeague, $orgUser), 'Organizer must pass canUserViewLeague');

$adminVisibleIds = array_map(static fn(League $l): int => $l->id, $leagueRepo->findVisibleForUser($adminUser));
assertTrue(in_array($privateLeagueId, $adminVisibleIds, true), 'Admin must see private league');
assertTrue($leagueRepo->canUserViewLeague($privateLeague, $adminUser), 'Admin must pass canUserViewLeague');

// Assigned referee and assigned coach gain access, and lose it when removed
$leagueRefereeRepo->assign($privateLeagueId, $outsiderUser->id, $orgId);
assertTrue($leagueRepo->canUserViewLeague($privateLeague, $outsiderUser), 'Assigned referee must see private league');
$leagueRefereeRepo->remove($privateLeagueId, $outsiderUser->id);
assertTrue(!$leagueRepo->canUserViewLeague($privateLeague, $outsiderUser), 'Removed referee must lose private league access');

$leagueCoachRepo->assign($privateLeagueId, $outsiderUser->id, $orgId);
assertTrue($leagueRepo->canUserViewLeague($privateLeague, $outsiderUser), 'Assigned coach must see private league');
$leagueCoachRepo->remove($privateLeagueId, $outsiderUser->id);
assertTrue(!$leagueRepo->canUserViewLeague($privateLeague, $outsiderUser), 'Removed coach must lose private league access');

// Switching back to public makes it visible to guests
$leagueRepo->update($privateLeagueId, 'Prywatna Liga Zamknięta', 'Piłka nożna', 'Wiosna 2027', 3, 1, 0, null, 'active', null, false);
$publicAgain = $leagueRepo->findById($privateLeagueId);
assertTrue($publicAgain !== null && !$publicAgain->isPrivate && $leagueRepo->canUserViewLeague($publicAgain, null), 'League switched to public should be visible to guests');

$passed++;
echo "[PASS] Private leagues visibility & access isolation\n";

echo "\nAll {$passed} test suites passed.\n";
