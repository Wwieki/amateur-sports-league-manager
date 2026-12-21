<?php

declare(strict_types=1);

session_start();

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/config/Database.php';

require_once __DIR__ . '/src/Models/User.php';
require_once __DIR__ . '/src/Models/League.php';
require_once __DIR__ . '/src/Models/Team.php';
require_once __DIR__ . '/src/Models/Player.php';
require_once __DIR__ . '/src/Models/MatchGame.php';
require_once __DIR__ . '/src/Models/MatchEvent.php';
require_once __DIR__ . '/src/Models/SubscriptionPlan.php';
require_once __DIR__ . '/src/Models/UserSubscription.php';

require_once __DIR__ . '/src/Repositories/UserRepository.php';
require_once __DIR__ . '/src/Repositories/LeagueRepository.php';
require_once __DIR__ . '/src/Repositories/TeamRepository.php';
require_once __DIR__ . '/src/Repositories/PlayerRepository.php';
require_once __DIR__ . '/src/Repositories/MatchRepository.php';
require_once __DIR__ . '/src/Repositories/LeagueRefereeRepository.php';
require_once __DIR__ . '/src/Repositories/LeagueCoachRepository.php';
require_once __DIR__ . '/src/Repositories/NotificationRepository.php';
require_once __DIR__ . '/src/Repositories/SubscriptionRepository.php';

require_once __DIR__ . '/src/Services/SchemaMigrationService.php';
require_once __DIR__ . '/src/Services/LeagueIconService.php';
require_once __DIR__ . '/src/Services/PasswordService.php';
require_once __DIR__ . '/src/Services/CsrfService.php';
require_once __DIR__ . '/src/Services/AuthService.php';
require_once __DIR__ . '/src/Services/StandingsService.php';
require_once __DIR__ . '/src/Services/ScheduleService.php';

require_once __DIR__ . '/src/Controllers/AuthController.php';
require_once __DIR__ . '/src/Controllers/SubscriptionController.php';
require_once __DIR__ . '/src/Controllers/LeagueController.php';
require_once __DIR__ . '/src/Controllers/TeamController.php';
require_once __DIR__ . '/src/Controllers/MatchController.php';
require_once __DIR__ . '/src/Controllers/NotificationController.php';
require_once __DIR__ . '/src/Controllers/AdminController.php';

try {
    $pdo = Database::getConnection();
    SchemaMigrationService::ensureSchema($pdo);
} catch (PDOException $exception) {
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="pl">
    <head>
        <meta charset="UTF-8">
        <title>Konfiguracja bazy danych</title>
        <link rel="stylesheet" href="public/css/style.css">
    </head>
    <body>
        <main class="container main-content">
            <div class="card">
                <h1>Brak połączenia z bazą danych</h1>
                <p class="subtitle">Upewnij się, że serwer MySQL (XAMPP) jest uruchomiony oraz że zaimportowano pliki <code>database/schema.sql</code> i <code>database/seed.sql</code>.</p>
                <p style="margin-top: 12px;"><strong>Szczegóły błędu:</strong> <?= e($exception->getMessage()) ?></p>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}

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

$authController = new AuthController($authService, $subscriptionRepo, $leagueRepo, $leagueRefereeRepo, $teamRepo);
$subscriptionController = new SubscriptionController($subscriptionRepo, $leagueRepo, $authService);
$leagueController = new LeagueController(
    $leagueRepo,
    $teamRepo,
    $matchRepo,
    $userRepo,
    $leagueRefereeRepo,
    $leagueCoachRepo,
    $notificationRepo,
    $subscriptionRepo,
    $standingsService,
    $scheduleService,
    $authService
);
$teamController = new TeamController($leagueRepo, $teamRepo, $playerRepo, $userRepo, $leagueRefereeRepo, $leagueCoachRepo, $subscriptionRepo, $authService);
$matchController = new MatchController($leagueRepo, $matchRepo, $playerRepo, $leagueRefereeRepo, $authService);
$notificationController = new NotificationController(
    $notificationRepo,
    $leagueRepo,
    $leagueRefereeRepo,
    $leagueCoachRepo,
    $subscriptionRepo,
    $authService
);
$adminController = new AdminController(
    $pdo,
    $userRepo,
    $leagueRepo,
    $teamRepo,
    $playerRepo,
    $matchRepo,
    $subscriptionRepo,
    $authService
);

$page = (string) ($_GET['page'] ?? 'home');
$selectedLeagueId = isset($_GET['league_id']) ? (int) $_GET['league_id'] : null;
$selectedMatchId = isset($_GET['match_id']) ? (int) $_GET['match_id'] : null;
$editLeagueId = isset($_GET['edit_league_id']) ? (int) $_GET['edit_league_id'] : null;
$editPlayerId = isset($_GET['edit_player_id']) ? (int) $_GET['edit_player_id'] : null;
$editEventId = isset($_GET['edit_event_id']) ? (int) $_GET['edit_event_id'] : null;
$roundFilter = isset($_GET['round']) && $_GET['round'] !== '' ? (int) $_GET['round'] : null;
$weekFilter = isset($_GET['week']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['week']) ? (string) $_GET['week'] : null;
$teamFilter = isset($_GET['team']) && $_GET['team'] !== '' ? (int) $_GET['team'] : null;
$statsSort = (string) ($_GET['stats_sort'] ?? 'goals');
$leagueSearch = isset($_GET['league_q']) ? trim((string) $_GET['league_q']) : null;

if ($page === 'logout') {
    $authController->logout();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!CsrfService::verify($_POST['csrf_token'] ?? null)) {
        $_SESSION['flash_error'] = 'Nieprawidłowy token bezpieczeństwa (CSRF). Odśwież stronę i spróbuj ponownie.';
        header('Location: index.php?page=' . urlencode($page));
        exit;
    }

    if ($page === 'login') {
        $authController->handleLogin();
    } elseif ($page === 'profile') {
        $authController->handleProfile();
    } elseif ($page === 'pricing') {
        $subscriptionController->handlePricingAction();
    } elseif ($page === 'organizer') {
        $leagueController->handleOrganizerAction();
    } elseif ($page === 'teams') {
        $teamController->handleTeamAction();
    } elseif ($page === 'protocol') {
        $matchController->handleProtocolAction();
    } elseif ($page === 'notifications') {
        $notificationController->handleNotificationAction();
    } elseif ($page === 'admin') {
        $adminController->handleAdminAction();
    }
}

$currentUser = $authService->getCurrentUser();
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$allowedPages = ['home', 'match', 'teams', 'pricing', 'organizer', 'protocol', 'notifications', 'profile', 'admin', 'login'];
if (!in_array($page, $allowedPages, true)) {
    $page = 'home';
}

$hasProtocolAccess = false;
$activeNotifications = [];
$activeNotificationsCount = 0;
if ($currentUser !== null) {
    $hasProtocolAccess = $currentUser->isAdmin() || count($leagueRepo->findLeaguesForProtocolUser($currentUser->id)) > 0;
    $activeNotifications = $notificationRepo->findActiveByUserId($currentUser->id);
    $activeNotificationsCount = count($activeNotifications);
}

$viewData = [];
if ($page === 'home') {
    $viewData = $leagueController->getHomeData($selectedLeagueId, $roundFilter, $teamFilter, $statsSort, $leagueSearch, $weekFilter);
    if ($viewData['activeLeague'] !== null) {
        $selectedLeagueId = $viewData['activeLeague']->id;
    }
} elseif ($page === 'match') {
    $viewData = $leagueController->getMatchDetailData((int) $selectedMatchId);
} elseif ($page === 'teams') {
    $viewData = $teamController->getTeamsPageData($selectedLeagueId, $editPlayerId, $leagueSearch);
    if ($viewData['activeLeague'] !== null) {
        $selectedLeagueId = $viewData['activeLeague']->id;
    }
} elseif ($page === 'pricing') {
    $viewData = $subscriptionController->getPricingData();
} elseif ($page === 'organizer') {
    $viewData = $leagueController->getOrganizerData($selectedLeagueId, $editLeagueId);
    if ($viewData['activeLeague'] !== null) {
        $selectedLeagueId = $viewData['activeLeague']->id;
    }
} elseif ($page === 'protocol') {
    $viewData = $matchController->getProtocolPageData($selectedLeagueId, $selectedMatchId, $editEventId);
    if ($viewData['activeLeague'] !== null) {
        $selectedLeagueId = $viewData['activeLeague']->id;
    }
} elseif ($page === 'notifications') {
    $viewData = $notificationController->getNotificationsData();
} elseif ($page === 'profile' && $currentUser !== null) {
    $viewData = $authController->getProfileData($currentUser->id);
} elseif ($page === 'admin') {
    $viewData = $adminController->getAdminData();
}

extract($viewData);

require __DIR__ . '/views/layout/header.php';
if ($page === 'home') {
    require __DIR__ . '/views/home.php';
} elseif ($page === 'match') {
    require __DIR__ . '/views/match_detail.php';
} elseif ($page === 'teams') {
    require __DIR__ . '/views/teams.php';
} elseif ($page === 'pricing') {
    require __DIR__ . '/views/pricing.php';
} elseif ($page === 'organizer') {
    require __DIR__ . '/views/organizer.php';
} elseif ($page === 'protocol') {
    require __DIR__ . '/views/match_protocol.php';
} elseif ($page === 'notifications') {
    require __DIR__ . '/views/notifications.php';
} elseif ($page === 'profile') {
    require __DIR__ . '/views/profile.php';
} elseif ($page === 'admin') {
    require __DIR__ . '/views/admin.php';
} elseif ($page === 'login') {
    require __DIR__ . '/views/login.php';
}
require __DIR__ . '/views/layout/footer.php';
