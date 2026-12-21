<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LigaSportowa - Organizacja Rozgrywek</title>
    <link rel="stylesheet" href="public/css/style.css?v=<?= (int) @filemtime(__DIR__ . '/../../public/css/style.css') ?>">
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
                    <?php
                    $notifReturnTo = 'index.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
                    $headerNotifs = $activeNotifications ?? [];
                    $headerNotifsCount = (int) ($activeNotificationsCount ?? count($headerNotifs));
                    ?>
                    <div class="notif-menu-wrap" data-notif-menu>
                        <button type="button"
                                class="notif-bell-btn"
                                data-notif-toggle
                                aria-expanded="false"
                                aria-haspopup="true"
                                title="Powiadomienia"
                                aria-label="Powiadomienia">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            <?php if ($headerNotifsCount > 0): ?>
                                <span class="notif-bell-count"><?= $headerNotifsCount ?></span>
                            <?php endif; ?>
                        </button>

                        <div class="notif-dropdown" data-notif-dropdown hidden role="region" aria-label="Powiadomienia">
                            <div class="notif-dropdown-head">
                                <strong>Powiadomienia</strong>
                                <span class="badge"><?= $headerNotifsCount ?></span>
                            </div>

                            <div class="notif-dropdown-list">
                                <?php if (count($headerNotifs) === 0): ?>
                                    <div class="notif-dropdown-empty">
                                        Brak nowych powiadomień.
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($headerNotifs as $notif): ?>
                                        <?php
                                        $notifId = (int) $notif['id'];
                                        $invitationId = isset($notif['invitation_id']) && $notif['invitation_id'] !== null ? (int) $notif['invitation_id'] : null;
                                        $invStatus = (string) ($notif['invitation_status'] ?? '');
                                        $type = (string) ($notif['type'] ?? '');
                                        $isPendingInvite = $invitationId !== null && $invStatus === 'pending' && $type === 'league_invitation';

                                        $itemClass = 'notif-dropdown-item';
                                        if ($isPendingInvite) {
                                            $itemClass .= ' notif-item-pending';
                                        } elseif ($type === 'invitation_accepted' || ($type === 'league_invitation' && $invStatus === 'accepted')) {
                                            $itemClass .= ' notif-item-accepted';
                                        } elseif ($type === 'invitation_rejected' || ($type === 'league_invitation' && $invStatus === 'rejected')) {
                                            $itemClass .= ' notif-item-rejected';
                                        }

                                        $badgeText = 'Informacja';
                                        $badgeClass = 'status-scheduled';
                                        if ($type === 'league_invitation') {
                                            if ($invStatus === 'pending') {
                                                $badgeText = 'Prośba o dołączenie';
                                                $badgeClass = 'status-pending';
                                            } elseif ($invStatus === 'accepted') {
                                                $badgeText = 'Zaakceptowano';
                                                $badgeClass = 'status-active';
                                            } elseif ($invStatus === 'rejected') {
                                                $badgeText = 'Odrzucono';
                                                $badgeClass = 'protocol-disputed';
                                            }
                                        } elseif ($type === 'invitation_accepted') {
                                            $badgeText = 'Zaakceptowano';
                                            $badgeClass = 'status-active';
                                        } elseif ($type === 'invitation_rejected') {
                                            $badgeText = 'Odrzucono';
                                            $badgeClass = 'protocol-disputed';
                                        }
                                        ?>
                                        <div class="<?= e($itemClass) ?>">
                                            <div class="notif-item-body">
                                                <div class="notif-item-meta">
                                                    <span class="status-pill <?= e($badgeClass) ?>"><?= e($badgeText) ?></span>
                                                    <?php if (!empty($notif['created_at'])): ?>
                                                        <small class="muted"><?= e(date('d.m H:i', strtotime((string) $notif['created_at']))) ?></small>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="notif-item-title"><?= e((string) $notif['title']) ?></div>
                                                <div class="notif-item-msg"><?= e((string) $notif['message']) ?></div>

                                                <?php if ($isPendingInvite): ?>
                                                    <div class="notif-item-actions">
                                                        <form method="post" action="index.php?page=notifications" data-preserve-scroll="true" data-notif-reopen="true" style="display:inline;">
                                                            <?= CsrfService::inputField() ?>
                                                            <input type="hidden" name="notification_action" value="accept_invitation">
                                                            <input type="hidden" name="invitation_id" value="<?= $invitationId ?>">
                                                            <input type="hidden" name="return_to" value="<?= e($notifReturnTo) ?>">
                                                            <button type="submit" class="btn btn-primary btn-sm">Zatwierdź i dołącz</button>
                                                        </form>
                                                        <form method="post" action="index.php?page=notifications" data-preserve-scroll="true" data-notif-reopen="true" style="display:inline;">
                                                            <?= CsrfService::inputField() ?>
                                                            <input type="hidden" name="notification_action" value="reject_invitation">
                                                            <input type="hidden" name="invitation_id" value="<?= $invitationId ?>">
                                                            <input type="hidden" name="return_to" value="<?= e($notifReturnTo) ?>">
                                                            <button type="submit" class="btn btn-danger btn-sm">Odrzuć</button>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <form method="post" action="index.php?page=notifications" data-preserve-scroll="true" data-notif-reopen="true" class="notif-item-dismiss">
                                                <?= CsrfService::inputField() ?>
                                                <input type="hidden" name="notification_action" value="dismiss_notification">
                                                <input type="hidden" name="notification_id" value="<?= $notifId ?>">
                                                <input type="hidden" name="return_to" value="<?= e($notifReturnTo) ?>">
                                                <button type="submit"
                                                        class="notification-dismiss-btn notification-dismiss-btn-sm"
                                                        title="<?= $isPendingInvite ? 'Najpierw zatwierdź lub odrzuć prośbę' : 'Oznacz jako przeczytane i ukryj' ?>"
                                                        aria-label="Oznacz powiadomienie jako przeczytane"
                                                        <?= $isPendingInvite ? 'disabled' : '' ?>>
                                                    &#10003;
                                                </button>
                                            </form>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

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
