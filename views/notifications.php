<?php
/** @var array<int, array<string, mixed>> $notifications */
/** @var User|null $currentUser */
?>

<section class="page-header">
    <div>
        <h1>Powiadomienia</h1>
        <p class="subtitle">Prośby o dołączenie do lig jako sędzia lub trener oraz informacje o odpowiedziach na zaproszenia.</p>
    </div>
</section>

<?php if ($currentUser === null): ?>
    <div class="alert alert-info">
        Zaloguj się, aby zobaczyć swoje powiadomienia. <a href="index.php?page=login">Przejdź do logowania</a>.
    </div>
<?php elseif (count($notifications) === 0): ?>
    <div class="card">
        <p class="muted">Brak nowych powiadomień. Gdy pojawią się prośby o dołączenie lub odpowiedzi na zaproszenia, zobaczysz je tutaj.</p>
    </div>
<?php else: ?>
    <div class="notifications-list">
        <?php foreach ($notifications as $notif): ?>
            <?php
            $notifId = (int) $notif['id'];
            $invitationId = isset($notif['invitation_id']) && $notif['invitation_id'] !== null ? (int) $notif['invitation_id'] : null;
            $invStatus = (string) ($notif['invitation_status'] ?? '');
            $type = (string) ($notif['type'] ?? '');
            $isPendingInvite = $invitationId !== null && $invStatus === 'pending' && $type === 'league_invitation';

            $cardClass = 'notification-card';
            if ($isPendingInvite) {
                $cardClass .= ' notification-card-pending';
            } elseif ($type === 'invitation_accepted' || ($type === 'league_invitation' && $invStatus === 'accepted')) {
                $cardClass .= ' notification-card-accepted';
            } elseif ($type === 'invitation_rejected' || ($type === 'league_invitation' && $invStatus === 'rejected')) {
                $cardClass .= ' notification-card-rejected';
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
            <div class="card <?= e($cardClass) ?>">
                <div class="notification-main">
                    <div class="notification-head">
                        <span class="status-pill <?= e($badgeClass) ?>"><?= e($badgeText) ?></span>
                        <?php if (!empty($notif['created_at'])): ?>
                            <small class="muted"><?= e(date('d.m.Y H:i', strtotime((string) $notif['created_at']))) ?></small>
                        <?php endif; ?>
                    </div>
                    <h3><?= e((string) $notif['title']) ?></h3>
                    <p><?= e((string) $notif['message']) ?></p>

                    <?php if ($isPendingInvite): ?>
                        <div class="notification-actions">
                            <form method="post" action="index.php?page=notifications" data-preserve-scroll="true" style="display:inline;">
                                <?= CsrfService::inputField() ?>
                                <input type="hidden" name="notification_action" value="accept_invitation">
                                <input type="hidden" name="invitation_id" value="<?= $invitationId ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Zatwierdź i dołącz</button>
                            </form>
                            <form method="post" action="index.php?page=notifications" data-preserve-scroll="true" style="display:inline;">
                                <?= CsrfService::inputField() ?>
                                <input type="hidden" name="notification_action" value="reject_invitation">
                                <input type="hidden" name="invitation_id" value="<?= $invitationId ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Odrzuć</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="notification-dismiss-wrap">
                    <form method="post" action="index.php?page=notifications" data-preserve-scroll="true">
                        <?= CsrfService::inputField() ?>
                        <input type="hidden" name="notification_action" value="dismiss_notification">
                        <input type="hidden" name="notification_id" value="<?= $notifId ?>">
                        <button type="submit"
                                class="notification-dismiss-btn"
                                title="<?= $isPendingInvite ? 'Najpierw zatwierdź lub odrzuć prośbę' : 'Oznacz jako przeczytane i ukryj' ?>"
                                aria-label="Oznacz powiadomienie jako przeczytane"
                                <?= $isPendingInvite ? 'disabled' : '' ?>>
                            &#10003;
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
