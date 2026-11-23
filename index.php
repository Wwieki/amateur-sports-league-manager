<?php

session_start();

require_once __DIR__ . '/config/Database.php';

require_once __DIR__ . '/src/Models/User.php';
require_once __DIR__ . '/src/Models/League.php';
require_once __DIR__ . '/src/Models/MatchGame.php';

require_once __DIR__ . '/src/Repositories/UserRepository.php';
require_once __DIR__ . '/src/Repositories/LeagueRepository.php';
require_once __DIR__ . '/src/Repositories/MatchRepository.php';

require_once __DIR__ . '/src/Services/AuthService.php';

require_once __DIR__ . '/src/Controllers/AuthController.php';
require_once __DIR__ . '/src/Controllers/LeagueController.php';

try {
    $pdo = Database::getConnection();
} catch (PDOException $exception) {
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
            <div class="box">
                <h1>Brak połączenia z bazą danych</h1>
                <p>Upewnij się, że serwer MySQL (XAMPP) jest uruchomiony oraz że zaimportowano pliki <code>database/schema.sql</code> i <code>database/seed.sql</code>.</p>
                <p><strong>Szczegóły błędu:</strong> <?= htmlspecialchars($exception->getMessage()) ?></p>
            </div>
        </main>
    </body>
    </html>
    <?php
    exit;
}

$userRepo = new UserRepository($pdo);
$leagueRepo = new LeagueRepository($pdo);
$matchRepo = new MatchRepository($pdo);

$authService = new AuthService($userRepo);

$authController = new AuthController($authService);
$leagueController = new LeagueController($leagueRepo, $matchRepo);

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$selectedLeagueId = isset($_GET['league_id']) ? (int) $_GET['league_id'] : null;

if ($page === 'logout') {
    $authController->logout();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $page === 'login') {
    $authController->handleLogin();
}

$currentUser = $authService->getCurrentUser();
$flashSuccess = isset($_SESSION['flash_success']) ? $_SESSION['flash_success'] : null;
$flashError = isset($_SESSION['flash_error']) ? $_SESSION['flash_error'] : null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

if ($page !== 'home' && $page !== 'login') {
    $page = 'home';
}

$leagues = [];
$activeLeague = null;
$matches = [];

if ($page === 'home') {
    $data = $leagueController->getHomeData($selectedLeagueId);
    $leagues = $data['leagues'];
    $activeLeague = $data['activeLeague'];
    $matches = $data['matches'];
    if ($activeLeague !== null) {
        $selectedLeagueId = $activeLeague->id;
    }
}

require __DIR__ . '/views/layout/header.php';
if ($page === 'home') {
    require __DIR__ . '/views/home.php';
} elseif ($page === 'login') {
    require __DIR__ . '/views/login.php';
}
require __DIR__ . '/views/layout/footer.php';
