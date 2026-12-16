<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LigaSportowa - Organizacja Rozgrywek</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php?page=home" class="brand">
                <span class="brand-mark">LS</span>
                <span class="brand-text">LigaSportowa</span>
            </a>

            <nav class="nav-links">
                <a href="index.php?page=home<?= isset($selectedLeagueId) && $selectedLeagueId ? '&league_id=' . (int) $selectedLeagueId : '' ?>"
                   class="nav-link <?= ($page === 'home' || $page === 'match') ? 'active' : '' ?>">
                    Tabela i Terminarz
                </a>
                <a href="index.php?page=teams<?= isset($selectedLeagueId) && $selectedLeagueId ? '&league_id=' . (int) $selectedLeagueId : '' ?>"
                   class="nav-link <?= $page === 'teams' ? 'active' : '' ?>">
                    Drużyny i Kadry
                </a>
                <a href="index.php?page=pricing"
                   class="nav-link <?= $page === 'pricing' ? 'active' : '' ?>">
                    Cennik
                </a>
                <?php if ($currentUser !== null): ?>
                    <a href="index.php?page=organizer<?= isset($selectedLeagueId) && $selectedLeagueId ? '&league_id=' . (int) $selectedLeagueId : '' ?>"
                       class="nav-link <?= $page === 'organizer' ? 'active' : '' ?>">
                        Moje Ligi
                    </a>
                <?php endif; ?>
                <?php if (!empty($hasProtocolAccess)): ?>
                    <a href="index.php?page=protocol<?= isset($selectedLeagueId) && $selectedLeagueId ? '&league_id=' . (int) $selectedLeagueId : '' ?>"
                       class="nav-link <?= $page === 'protocol' ? 'active' : '' ?>">
                        Protokół Meczowy
                    </a>
                <?php endif; ?>
                <?php if ($currentUser !== null && $currentUser->isAdmin()): ?>
                    <a href="index.php?page=admin"
                       class="nav-link <?= $page === 'admin' ? 'active' : '' ?>">
                        Panel Admina
                    </a>
                <?php endif; ?>
            </nav>

            <div class="user-bar">
                <?php if ($currentUser !== null): ?>
                    <a href="index.php?page=profile" class="user-badge <?= $page === 'profile' ? 'active' : '' ?>" title="Zarządzaj profilem">
                        <strong><?= e($currentUser->getFullName()) ?></strong>
                        <small><?= $currentUser->isAdmin() ? 'Administrator | Mój Profil' : 'Mój Profil' ?></small>
                    </a>
                    <a href="index.php?page=logout" class="btn btn-outline btn-sm">Wyloguj</a>
                <?php else: ?>
                    <a href="index.php?page=login" class="btn btn-primary btn-sm">Zaloguj się</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="container main-content">
        <?php if (!empty($flashSuccess)): ?>
            <div class="alert alert-success"><?= e($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if (!empty($flashError)): ?>
            <div class="alert alert-error"><?= e($flashError) ?></div>
        <?php endif; ?>
