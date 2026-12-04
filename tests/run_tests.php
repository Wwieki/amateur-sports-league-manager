<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Models/User.php';
require_once __DIR__ . '/../src/Models/League.php';
require_once __DIR__ . '/../src/Models/Team.php';
require_once __DIR__ . '/../src/Models/Player.php';
require_once __DIR__ . '/../src/Models/MatchGame.php';
require_once __DIR__ . '/../src/Models/MatchEvent.php';

require_once __DIR__ . '/../src/Repositories/UserRepository.php';
require_once __DIR__ . '/../src/Repositories/LeagueRepository.php';
require_once __DIR__ . '/../src/Repositories/TeamRepository.php';
require_once __DIR__ . '/../src/Repositories/PlayerRepository.php';
require_once __DIR__ . '/../src/Repositories/MatchRepository.php';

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
            full_name TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT \'coach\',
            is_active INTEGER NOT NULL DEFAULT 1,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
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
    ');

    return $pdo;
}

$_SESSION = [];
$pdo = createInMemoryDb();

$userRepo = new UserRepository($pdo);
$leagueRepo = new LeagueRepository($pdo);
$teamRepo = new TeamRepository($pdo);
$playerRepo = new PlayerRepository($pdo);
$matchRepo = new MatchRepository($pdo);

$authService = new AuthService($userRepo);
$standingsService = new StandingsService($matchRepo);
$scheduleService = new ScheduleService($matchRepo, $leagueRepo);

$passed = 0;

// 1. AuthService: registration, login, inactive block, profile & password update
$reg = $authService->register('org@test.pl', 'secret123', 'Jan Organizator', 'organizer');
assertTrue($reg['success'], 'Organizer registration should succeed');
$orgId = $reg['user']->id;

$regCoach = $authService->register('coach@test.pl', 'secret123', 'Adam Trener', 'coach');
assertTrue($regCoach['success'], 'Coach registration should succeed');
$coachId = $regCoach['user']->id;

$loginOk = $authService->login('coach@test.pl', 'secret123');
assertTrue($loginOk['success'], 'Coach login should succeed');

$userRepo->updateRoleAndStatus($coachId, 'coach', false);
$loginBlocked = $authService->login('coach@test.pl', 'secret123');
assertTrue(!$loginBlocked['success'], 'Blocked user login should fail');
$userRepo->updateRoleAndStatus($coachId, 'coach', true);

$profUpdate = $authService->updateProfile($coachId, 'Adam Trener Nowy', 'coach_new@test.pl');
assertTrue($profUpdate['success'], 'Profile update should succeed');

$pwdUpdate = $authService->changePassword($coachId, 'secret123', 'newpass123', 'newpass123');
assertTrue($pwdUpdate['success'], 'Password change should succeed');
$loginNewPwd = $authService->login('coach_new@test.pl', 'newpass123');
assertTrue($loginNewPwd['success'], 'Login with new password should succeed');
$passed++;
echo "[PASS] AuthService (register, login, block, profile, password)\n";

// 2. League, Teams (approval), and Players CRUD
$leagueId = $leagueRepo->create($orgId, 'Liga Testowa', 'Piłka nożna', '2026', 3, 1, 0, 'Regulamin testowy');
$league = $leagueRepo->findById($leagueId);
assertTrue($league !== null && $league->rules === 'Regulamin testowy', 'League should be created with rules');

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
echo "[PASS] League, Team approval, and Player CRUD\n";

// 3. ScheduleService: 3 teams odd count + double round-robin
$teams = $teamRepo->findByLeagueId($leagueId, true);
$createdSingle = $scheduleService->generateRoundRobin($league, $teams, '2026-12-10 18:00:00', 'Orlik 1', 7, false);
assertEquals(3, $createdSingle, '3 teams single round-robin should create 3 matches');

$createdDouble = $scheduleService->generateRoundRobin($league, $teams, '2026-12-10 18:00:00', 'Orlik 1', 7, true);
assertEquals(6, $createdDouble, '3 teams double round-robin should create 6 matches');
$passed++;
echo "[PASS] ScheduleService (single & double round-robin with odd teams)\n";

// 4. Match Protocol, Events, Verification, Dispute & Standings head-to-head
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

// 5. StandingsService head-to-head tie-breaker test
$h2hTeams = [
    new Team(['id' => 10, 'name' => 'Alpha FC', 'is_approved' => 1]),
    new Team(['id' => 11, 'name' => 'Beta FC', 'is_approved' => 1]),
    new Team(['id' => 12, 'name' => 'Gamma FC', 'is_approved' => 1]),
];
// Alpha beats Beta 1-0 (H2H favors Alpha), Beta beats Gamma 5-0 (Beta has better overall GD), Gamma loses to Alpha 0-1
// Wait: Alpha (6 pts: beat Beta 1-0, lost to Gamma? No, if Alpha has 3 pts and Beta has 3 pts):
// Alpha beats Beta 1-0, Beta beats Gamma 5-0, Gamma beats Alpha 1-0 -> all 3 pts, Alpha & Gamma & Beta H2H:
// Let's test 2 tied teams: Alpha (3 pts, beats Beta 2-1, loses to Gamma 0-4 -> overall GD -3), Beta (3 pts, loses to Alpha 1-2, beats Gamma 3-0 -> overall GD +2).
// Even though Beta has better overall GD (+2 vs -3), Alpha won head-to-head 2-1 so Alpha MUST rank above Beta!
$h2hMatches = [
    new MatchGame(['id' => 1, 'home_team_id' => 10, 'away_team_id' => 11, 'home_score' => 2, 'away_score' => 1, 'status' => 'finished']),
    new MatchGame(['id' => 2, 'home_team_id' => 10, 'away_team_id' => 12, 'home_score' => 0, 'away_score' => 4, 'status' => 'finished']),
    new MatchGame(['id' => 3, 'home_team_id' => 11, 'away_team_id' => 12, 'home_score' => 3, 'away_score' => 0, 'status' => 'finished']),
    new MatchGame(['id' => 4, 'home_team_id' => 12, 'away_team_id' => 10, 'home_score' => 2, 'away_score' => 0, 'status' => 'finished']),
];
// Gamma has 6 pts (1st), Alpha has 3 pts (beat Beta 2-1), Beta has 3 pts (lost to Alpha 1-2).
$table = $standingsService->calculateStandings($league, $h2hTeams, $h2hMatches);
assertEquals('Gamma FC', $table[0]['team_name'], 'Gamma FC should be 1st with 6 pts');
assertEquals('Alpha FC', $table[1]['team_name'], 'Alpha FC should be 2nd via head-to-head despite worse overall GD');
assertEquals('Beta FC', $table[2]['team_name'], 'Beta FC should be 3rd');
$passed++;
echo "[PASS] StandingsService head-to-head tie-breaker\n";

// 6. CsrfService verification
$token = CsrfService::getToken();
assertTrue(CsrfService::verify($token), 'Valid CSRF token should verify');
assertTrue(!CsrfService::verify('invalid-token'), 'Invalid CSRF token should fail');
$passed++;
echo "[PASS] CsrfService token generation and verification\n";

echo "\nAll {$passed} test suites passed.\n";
