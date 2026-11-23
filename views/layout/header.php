<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Amatorska Liga Sportowa - Prototyp 1</title>
    <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="container">
            <div class="topbar-row">
                <strong>Amatorska Liga Sportowa (Prototyp 1)</strong>
                <div class="user-info">
                    <?php if ($currentUser !== null): ?>
                        Zalogowany: <strong><?= htmlspecialchars($currentUser->fullName) ?></strong> (Rola: <?= htmlspecialchars($currentUser->getRoleLabel()) ?>)
                        | <a href="index.php?page=logout">Wyloguj</a>
                    <?php else: ?>
                        Niezalogowany (Gość)
                    <?php endif; ?>
                </div>
            </div>
            <nav class="nav">
                <a href="index.php?page=home<?= $selectedLeagueId ? '&league_id=' . (int) $selectedLeagueId : '' ?>"
                   class="<?= $page === 'home' ? 'active' : '' ?>">Terminarz meczów</a>
                <?php if ($currentUser === null): ?>
                    <a href="index.php?page=login" class="<?= $page === 'login' ? 'active' : '' ?>">Logowanie</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <?php if ($flashSuccess): ?>
            <div class="msg msg-ok"><?= htmlspecialchars($flashSuccess) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="msg msg-err"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>
